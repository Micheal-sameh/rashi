<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\AvarewaseSsoController;
use App\Http\Requests\AdminLoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        AvarewaseSsoController::requireFreshSsoLogin($request);

        return redirect()->route('loginPage');
    }
}
