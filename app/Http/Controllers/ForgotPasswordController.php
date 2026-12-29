<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Services\RefreshTokenService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    /**
     * Display the form to request a password reset link.
     */
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle sending the reset link email.
     */
    public function sendResetLinkEmail(ForgotPasswordRequest $request)
    {
        // Sent after the response, so its timing does not show whether the account exists.
        $credentials = $request->only('email');
        dispatch(fn () => Password::sendResetLink($credentials))->afterResponse();

        \Log::info('Password reset link requested', [
            'email_hash' => hash('sha256', strtolower($request->email)),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now(),
        ]);

        return back()->with(['status' => 'If an account exists for that email, a password reset link has been sent.']);
    }

    /**
     * Display the password reset form.
     */
    public function showResetForm(Request $request)
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle password reset.
     */
    public function reset(ResetPasswordRequest $request)
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                // Whoever else holds the account loses it too.
                $user->endSessions();
                $user->tokens()->delete();
                app(RefreshTokenService::class)->revokeAllForUser($user->id);

                event(new PasswordReset($user));

                // Custom logic: Log successful password reset
                \Log::info('Password reset successful', [
                    'user_id' => $user->id,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'timestamp' => now(),
                ]);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('loginPage')->with('status', 'Your password has been reset successfully!')
            : back()->withErrors(['email' => 'The password reset link is invalid or has expired.']);
    }
}
