<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\AvarewaseSsoController;
use App\Http\Requests\AdminLoginRequest;
use App\Http\Requests\AdminQrLoginRequest;
use App\Services\AdminAuthService;
use App\Services\QrCodeCredentialsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class AuthController extends Controller
{
    public function loginPage()
    {
        return view('auth.login');
    }

    public function login(AdminLoginRequest $request)
    {
        // The password-login form is only rendered outside production
        // (resources/views/auth/login.blade.php); enforce the same rule
        // server-side so the endpoint can't be reached directly in prod.
        abort_unless(! app()->isProduction(), 404);

        $credentials = $request->only('membership_code', 'password');
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();
            if (! $user->hasRole(['admin'])) {
                Auth::logout();

                return redirect()->back()
                    ->withInput($request->only('membership_code', 'remember'))
                    ->withErrors(['membership_code' => __('messages.unauthorized')]);
            }

            $request->session()->regenerate();

            return redirect()->intended(route('competitions.index'))
                ->with('success', __('messages.welcome_back_admin'))
                ->with('show_install_prompt', true);
        }

        return redirect()->back()
            ->withInput($request->only('membership_code', 'remember'))
            ->withErrors(['membership_code' => __('auth.failed')]);
    }

    public function loginWithQr(AdminQrLoginRequest $request, QrCodeCredentialsService $qrCodeCredentialsService, AdminAuthService $adminAuthService)
    {
        // Like password login, QR login is a dev-only fallback: in production
        // the dashboard is SSO-only, so that revoking an admin on the SSO
        // can't be sidestepped by scanning a membership QR code instead.
        abort_unless(! app()->isProduction(), 404);

        try {
            $credentials = $qrCodeCredentialsService->decode($request->qr_code);
        } catch (InvalidArgumentException) {
            return redirect()->back()->withErrors(['qr_code' => __('messages.invalid_qr_code')]);
        }

        $user = $adminAuthService->findAdminByMembershipCode($credentials['membership_code']);

        if (! $user) {
            return redirect()->back()->withErrors(['qr_code' => __('messages.unauthorized')]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('competitions.index'))
            ->with('success', __('messages.welcome_back_admin'))
            ->with('show_install_prompt', true);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        AvarewaseSsoController::requireFreshSsoLogin($request);

        return redirect()->route('loginPage');
    }
}
