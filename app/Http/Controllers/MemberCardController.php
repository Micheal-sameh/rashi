<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\AvarewaseSsoController;
use App\Models\AppleWalletRegistration;
use App\Services\AppleWalletService;
use App\Services\GoogleWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberCardController extends Controller
{
    public function __construct(
        protected GoogleWalletService $googleWallet,
        protected AppleWalletService $appleWallet,
    ) {}

    public function login()
    {
        if (Auth::guard('member')->check()) {
            return redirect()->route('member.card');
        }

        return view('member.login');
    }

    public function show()
    {
        $user = Auth::guard('member')->user();

        $google = $this->googleWallet->isConfigured()
            ? rescue(fn () => $this->googleWallet->card($user))
            : null;

        // Only the platforms that are set up get a button.
        $wallets = [];
        if ($google) {
            $wallets['google'] = ['url' => $google['url'], 'added' => $google['added']];
        }
        if ($this->appleWallet->isConfigured()) {
            $wallets['apple'] = [
                'url' => route('member.card.apple'),
                'added' => AppleWalletRegistration::where('user_id', $user->id)->exists(),
            ];
        }

        return view('member.card', compact('user', 'wallets'));
    }

    public function applePass()
    {
        abort_unless($this->appleWallet->isConfigured(), 404);

        return $this->appleWallet->download(Auth::guard('member')->user());
    }

    public function logout(Request $request)
    {
        // The web app on this browser must not offer the account again.
        $user = Auth::guard('member')->user();
        $user->tokens()->where('name', WebAppController::TOKEN_NAME)->delete();
        $request->session()->forget(WebAppController::ACCOUNTS_KEY.'.'.$user->id);

        // Not invalidate(): an admin may be logged in on the same browser.
        Auth::guard('member')->logoutCurrentDevice();
        // true: the old session record would otherwise stay signed in.
        $request->session()->regenerate(true);
        AvarewaseSsoController::requireFreshSsoLogin($request);

        return redirect()->route('member.login');
    }

    /** Lets members install the card page, separately from the admin app. */
    public function manifest()
    {
        $icon = asset('wallet/logo.png');

        return response()->json([
            'name' => config('wallet.organization_name'),
            'short_name' => config('wallet.organization_name'),
            'start_url' => route('member.card'),
            'scope' => url('/me').'/',
            'display' => 'standalone',
            'lang' => 'ar',
            'dir' => 'rtl',
            'background_color' => '#ffffff',
            'theme_color' => '#2e7d32',
            'icons' => [['src' => $icon, 'sizes' => '660x660', 'type' => 'image/png']],
        ])->header('Content-Type', 'application/manifest+json');
    }
}
