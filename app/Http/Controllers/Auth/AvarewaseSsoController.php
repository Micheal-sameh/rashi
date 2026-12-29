<?php

namespace App\Http\Controllers\Auth;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Exceptions\SsoProvisioningException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SsoCallbackRequest;
use App\Models\User;
use Avarewase\SsoClient\Client\AvarewaseClient;
use Avarewase\SsoClient\DataObjects\AvarewaseTokens;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use Avarewase\SsoClient\Events\AvarewaseUserAuthenticated;
use Avarewase\SsoClient\Exceptions\AvarewaseConnectionException;
use Avarewase\SsoClient\Exceptions\AvarewaseTokenException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Custom web login flow for the SSO — kept separate from the package's own
 * routes/controller (config('avarewase-sso.routes.enabled') is false, see
 * AppServiceProvider) because rashi's web dashboard is for staff only: a
 * successfully authenticated Avarewase identity that holds none of
 * User::PANEL_ROLES locally must be rejected here rather than logged in, which
 * the package's default controller has no hook for.
 */
class AvarewaseSsoController extends Controller
{
    protected const SESSION_STATE_KEY = 'avarewase_sso.state';

    protected const SESSION_VERIFIER_KEY = 'avarewase_sso.code_verifier';

    protected const SESSION_FORCE_LOGIN_KEY = 'avarewase_sso.force_login';

    /** Who started the login: the admin dashboard or the members' page. */
    protected const SESSION_AUDIENCE_KEY = 'avarewase_sso.audience';

    /** Set when a member started the login from the web app at /app. */
    protected const SESSION_RETURN_KEY = 'avarewase_sso.return';

    public function __construct(protected AvarewaseClient $client) {}

    /**
     * Members share the admins' callback URL, so nothing new has to be
     * registered on the SSO.
     */
    public function redirectMember(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_RETURN_KEY);

        return $this->redirect($request, 'member');
    }

    /** Member login that comes back to the web app; `add` signs in another account. */
    public function redirectWebApp(Request $request): RedirectResponse
    {
        $request->session()->put(self::SESSION_RETURN_KEY, 'app');

        if ($request->boolean('add')) {
            self::requireFreshSsoLogin($request);
        }

        return $this->redirect($request, 'member');
    }

    public function redirect(Request $request, string $audience = 'admin'): RedirectResponse
    {
        $state = $this->client->pkce()->state();
        $verifier = $this->client->pkce()->verifier();
        $challenge = $this->client->pkce()->challengeFor($verifier);

        $request->session()->put(self::SESSION_STATE_KEY, $state);
        $request->session()->put(self::SESSION_VERIFIER_KEY, $verifier);
        $request->session()->put(self::SESSION_AUDIENCE_KEY, $audience);

        $url = $this->client->authorizationUrl($state, $challenge);

        // After a local logout, make the SSO ask for credentials again
        // (OIDC prompt=login) instead of silently reusing its own session,
        // so logging out here actually stops the next person at this
        // browser from being signed straight back in.
        if ($request->session()->get(self::SESSION_FORCE_LOGIN_KEY)) {
            $url .= '&'.http_build_query(['prompt' => 'login']);
        }

        return redirect()->away($url);
    }

    /**
     * Called by the local logout flow, on the fresh post-logout session.
     */
    public static function requireFreshSsoLogin(Request $request): void
    {
        $request->session()->put(self::SESSION_FORCE_LOGIN_KEY, true);
    }

    public function callback(SsoCallbackRequest $request, RashiAvarewaseUserProvisioner $provisioner): RedirectResponse
    {
        $expectedState = $request->session()->pull(self::SESSION_STATE_KEY);
        $verifier = $request->session()->pull(self::SESSION_VERIFIER_KEY);
        $isMember = $request->session()->pull(self::SESSION_AUDIENCE_KEY) === 'member';
        $toWebApp = $request->session()->pull(self::SESSION_RETURN_KEY) === 'app' && $isMember;
        $loginRoute = match (true) {
            $toWebApp => 'webapp',
            $isMember => 'member.login',
            default => 'loginPage',
        };

        // The SSO reports a refused or failed authorization with `error`
        // instead of `code`; access_denied means the user cancelled.
        if ($request->filled('error')) {
            Log::info('Avarewase SSO login callback returned an error.', ['error' => $request->query('error')]);

            return redirect()->route($loginRoute)->withErrors(['membership_code' => $request->query('error') === 'access_denied'
                ? __('messages.sso_login_cancelled')
                : __('auth.failed')]);
        }

        // A missing or mismatched state is usually benign (session expired,
        // back button, callback opened in another tab) but may be a forged
        // callback: either way, refuse it and send the user back to retry
        // rather than surfacing an error page.
        if (! $expectedState || ! hash_equals($expectedState, (string) $request->query('state'))) {
            Log::info('Avarewase SSO login callback state mismatch.');

            return redirect()->route($loginRoute)
                ->withErrors(['membership_code' => __('messages.sso_session_expired')]);
        }

        try {
            $tokens = $this->client->exchangeCodeForTokens($request->string('code'), $verifier);
            $userInfo = $this->client->userInfo($tokens->accessToken);
        } catch (AvarewaseConnectionException $e) {
            Log::warning('Avarewase SSO unreachable during web login callback.', ['error' => $e->getMessage()]);

            return redirect()->route($loginRoute)
                ->withErrors(['membership_code' => __('messages.sso_unavailable')]);
        } catch (AvarewaseTokenException $e) {
            Log::info('Avarewase SSO rejected the login callback.', ['error' => $e->getMessage()]);

            return redirect()->route($loginRoute)
                ->withErrors(['membership_code' => __('auth.failed')]);
        }

        if ($isMember) {
            return $this->loginMember($request, $provisioner, $userInfo, $tokens, $toWebApp);
        }

        if (! $provisioner->findLocalUser($userInfo)?->hasRole(User::PANEL_ROLES)) {
            return redirect()->route($loginRoute)
                ->withErrors(['membership_code' => __('messages.unauthorized')]);
        }

        try {
            /** @var User $user */
            $user = $provisioner->resolve($userInfo);
        } catch (SsoProvisioningException $e) {
            Log::info('Avarewase SSO web login could not be provisioned.', ['error' => $e->getMessage()]);

            return redirect()->route($loginRoute)
                ->withErrors(['membership_code' => __('auth.failed')]);
        }

        if (! $user->hasRole(User::PANEL_ROLES)) {
            return redirect()->route($loginRoute)
                ->withErrors(['membership_code' => __('messages.unauthorized')]);
        }

        Auth::guard(config('avarewase-sso.guard'))->login($user);

        $request->session()->regenerate();

        $request->session()->forget(self::SESSION_FORCE_LOGIN_KEY);

        AvarewaseUserAuthenticated::dispatch($user, $userInfo, $tokens);

        return redirect()->intended($user->panelHome())
            ->with('success', __($user->hasRole('admin') ? 'messages.flash_welcome_admin' : 'messages.welcome_back'));
    }

    protected function loginMember(
        Request $request,
        RashiAvarewaseUserProvisioner $provisioner,
        AvarewaseUserInfo $userInfo,
        AvarewaseTokens $tokens,
        bool $toWebApp,
    ): RedirectResponse {
        try {
            /** @var User $user */
            $user = $provisioner->resolve($userInfo);
        } catch (SsoProvisioningException $e) {
            Log::info('Avarewase SSO member login could not be provisioned.', ['error' => $e->getMessage()]);

            return redirect()->route($toWebApp ? 'webapp' : 'member.login')
                ->withErrors(['membership_code' => __('auth.failed')]);
        }

        $request->session()->forget('webapp.accounts.'.$user->id);

        // The web app stays signed in, like the mobile app does.
        Auth::guard('member')->login($user, $toWebApp);

        $request->session()->regenerate();

        $request->session()->forget(self::SESSION_FORCE_LOGIN_KEY);

        AvarewaseUserAuthenticated::dispatch($user, $userInfo, $tokens);

        return redirect()->route($toWebApp ? 'webapp' : 'member.card')->with('just_logged_in', true);
    }
}
