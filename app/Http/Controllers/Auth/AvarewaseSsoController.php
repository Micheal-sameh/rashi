<?php

namespace App\Http\Controllers\Auth;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Exceptions\SsoProvisioningException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SsoCallbackRequest;
use App\Models\User;
use Avarewase\SsoClient\Client\AvarewaseClient;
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
 * AppServiceProvider) because rashi's web dashboard is admin-only: a
 * successfully authenticated Avarewase identity that doesn't hold the
 * "admin" role locally must be rejected here rather than logged in, which
 * the package's default controller has no hook for.
 */
class AvarewaseSsoController extends Controller
{
    protected const SESSION_STATE_KEY = 'avarewase_sso.state';

    protected const SESSION_VERIFIER_KEY = 'avarewase_sso.code_verifier';

    public function __construct(protected AvarewaseClient $client) {}

    public function redirect(Request $request): RedirectResponse
    {
        $state = $this->client->pkce()->state();
        $verifier = $this->client->pkce()->verifier();
        $challenge = $this->client->pkce()->challengeFor($verifier);

        $request->session()->put(self::SESSION_STATE_KEY, $state);
        $request->session()->put(self::SESSION_VERIFIER_KEY, $verifier);

        return redirect()->away($this->client->authorizationUrl($state, $challenge));
    }

    public function callback(SsoCallbackRequest $request, RashiAvarewaseUserProvisioner $provisioner): RedirectResponse
    {
        $expectedState = $request->session()->pull(self::SESSION_STATE_KEY);
        $verifier = $request->session()->pull(self::SESSION_VERIFIER_KEY);

        // A missing or mismatched state is usually benign (session expired,
        // back button, callback opened in another tab) but may be a forged
        // callback: either way, refuse it and send the user back to retry
        // rather than surfacing an error page.
        if (! $expectedState || ! hash_equals($expectedState, (string) $request->query('state'))) {
            Log::info('Avarewase SSO login callback state mismatch.');

            return redirect()->route('loginPage')
                ->withErrors(['membership_code' => __('messages.sso_session_expired')]);
        }

        try {
            $tokens = $this->client->exchangeCodeForTokens($request->string('code'), $verifier);
            $userInfo = $this->client->userInfo($tokens->accessToken);
        } catch (AvarewaseConnectionException $e) {
            Log::warning('Avarewase SSO unreachable during web login callback.', ['error' => $e->getMessage()]);

            return redirect()->route('loginPage')
                ->withErrors(['membership_code' => __('messages.sso_unavailable')]);
        } catch (AvarewaseTokenException $e) {
            Log::info('Avarewase SSO rejected the login callback.', ['error' => $e->getMessage()]);

            return redirect()->route('loginPage')
                ->withErrors(['membership_code' => __('auth.failed')]);
        }

        if (! $provisioner->findLocalUser($userInfo)?->hasRole('admin')) {
            return redirect()->route('loginPage')
                ->withErrors(['membership_code' => __('messages.unauthorized')]);
        }

        try {
            /** @var User $user */
            $user = $provisioner->resolve($userInfo);
        } catch (SsoProvisioningException $e) {
            Log::info('Avarewase SSO web login could not be provisioned.', ['error' => $e->getMessage()]);

            return redirect()->route('loginPage')
                ->withErrors(['membership_code' => __('auth.failed')]);
        }

        if (! $user->hasRole('admin')) {
            return redirect()->route('loginPage')
                ->withErrors(['membership_code' => __('messages.unauthorized')]);
        }

        Auth::guard(config('avarewase-sso.guard'))->login($user);

        $request->session()->regenerate();

        AvarewaseUserAuthenticated::dispatch($user, $userInfo, $tokens);

        return redirect()->intended(route('competitions.index'))->with('success', __('messages.flash_welcome_admin'));
    }
}
