<?php

namespace App\Http\Controllers;

use App\Auth\SessionVersion;
use App\Http\Controllers\Auth\AvarewaseSsoController;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Shell and session endpoints of the web app. The screens call the same /api
 * routes as the mobile app, with a short-lived token minted from the member
 * session here, so quiz, points and order rules exist in one place only.
 */
class WebAppController extends Controller
{
    /**
     * Accounts signed in on this browser: user id => fingerprint of the
     * remember token. Revoking a user on the SSO rotates that token, which
     * drops the account from every browser holding it.
     */
    public const ACCOUNTS_KEY = 'webapp.accounts';

    public const TOKEN_NAME = 'webapp';

    public function show(Request $request)
    {
        $user = Auth::guard('member')->user();

        if ($user && ! $this->remember($request, $user)) {
            $user = $this->dropRevoked($request);
        }

        return response()
            ->view('webapp', [
                'signedIn' => (bool) $user,
                'justLoggedIn' => (bool) $request->session()->get('just_logged_in'),
            ])
            // Holds a CSRF token and the login state, so it is never reused.
            ->header('Cache-Control', 'no-store, private');
    }

    public function token(Request $request): JsonResponse
    {
        $user = Auth::guard('member')->user();

        if (! $this->remember($request, $user)) {
            // Failing makes the page reload, as the next account if there is one.
            $this->dropRevoked($request);
            abort(401);
        }

        $user->tokens()->where('name', self::TOKEN_NAME)->where('expires_at', '<', now())->delete();

        $expires = now()->addMinutes((int) (config('sanctum.expiration') ?: 60));
        $token = $user->createToken(self::TOKEN_NAME, ['*'], $expires);

        $accounts = User::with('media')->findMany(array_keys($this->accounts($request)));

        return response()->json([
            'token' => $token->plainTextToken,
            'user_id' => $user->id,
            'accounts' => $accounts->map(fn (User $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'membership_code' => $account->membership_code,
                'profile_image' => $account->getFirstMediaUrl('profile_images'),
            ])->values(),
        ]);
    }

    public function switchAccount(Request $request): JsonResponse
    {
        $id = (int) $request->validate(['user_id' => ['required', 'integer']])['user_id'];

        // Only an account that has itself signed in on this browser.
        abort_unless(isset($this->accounts($request)[$id]), 403);

        $this->signIn($request, $id);

        return response()->json(['signed_in' => true]);
    }

    /** Signs one account out of this browser, like removing it in the mobile app. */
    public function logout(Request $request): JsonResponse
    {
        $current = Auth::guard('member')->user();
        $id = (int) ($request->validate(['user_id' => ['nullable', 'integer']])['user_id'] ?? $current->id);

        $accounts = $this->accounts($request);
        abort_unless(isset($accounts[$id]), 403);

        // Web tokens only: the same member's phone stays signed in.
        User::find($id)?->tokens()->where('name', self::TOKEN_NAME)->delete();

        unset($accounts[$id]);
        $request->session()->put(self::ACCOUNTS_KEY, $accounts);

        // Otherwise the SSO's own session signs the removed account straight back in.
        AvarewaseSsoController::requireFreshSsoLogin($request);

        if ($id !== $current->id) {
            return response()->json(['signed_in' => true]);
        }

        if ($next = array_key_first($accounts)) {
            $this->signIn($request, $next);

            return response()->json(['signed_in' => true]);
        }

        $this->endSession($request);

        return response()->json(['signed_in' => false]);
    }

    /**
     * Records the current account the first time it is seen. False when its
     * fingerprint has changed since, which means access was revoked.
     */
    protected function remember(Request $request, User $user): bool
    {
        // Checked first, so a revoked session is never recorded as a new account.
        if (! SessionVersion::isCurrent($request->session(), 'member', $user)) {
            return false;
        }

        $accounts = $request->session()->get(self::ACCOUNTS_KEY, []);
        $accounts[$user->id] ??= $this->fingerprint($user);
        $request->session()->put(self::ACCOUNTS_KEY, $accounts);

        return hash_equals($accounts[$user->id], $this->fingerprint($user));
    }

    /**
     * Signs out the current account only, as its access was revoked. The next
     * account that is still valid takes over and is returned, if there is one.
     */
    protected function dropRevoked(Request $request): ?User
    {
        $accounts = $this->accounts($request);
        unset($accounts[Auth::guard('member')->id()]);

        if (! $next = array_key_first($accounts)) {
            $this->endSession($request);

            return null;
        }

        $request->session()->put(self::ACCOUNTS_KEY, $accounts);
        $this->signIn($request, $next);

        return Auth::guard('member')->user();
    }

    protected function endSession(Request $request): void
    {
        // Not invalidate(): an admin may be logged in on the same browser.
        Auth::guard('member')->logoutCurrentDevice();
        $request->session()->forget(self::ACCOUNTS_KEY);
        // true: the old session record would otherwise stay signed in.
        $request->session()->regenerate(true);
    }

    protected function signIn(Request $request, int $id): void
    {
        Auth::guard('member')->loginUsingId($id, true);
        $request->session()->regenerate();
    }

    /** The accounts that are still valid. */
    protected function accounts(Request $request): array
    {
        $stored = $request->session()->get(self::ACCOUNTS_KEY, []);
        $users = User::findMany(array_keys($stored))->keyBy('id');

        return array_filter(
            $stored,
            fn (string $fingerprint, int $id) => isset($users[$id]) && hash_equals($fingerprint, $this->fingerprint($users[$id])),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    protected function fingerprint(User $user): string
    {
        return hash('sha256', (string) $user->getRememberToken());
    }
}
