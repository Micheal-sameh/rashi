<?php

namespace App\Http\Controllers\Api;

use App\Models\AppleWalletRegistration;
use App\Models\User;
use App\Services\AppleWalletService;
use App\Services\GoogleWalletService;
use Illuminate\Support\Facades\URL;

class WalletController extends BaseController
{
    public function __construct(
        protected GoogleWalletService $googleWallet,
        protected AppleWalletService $appleWallet,
    ) {}

    public function links()
    {
        // Fresh read: the authenticated user may be cached with old points.
        $user = User::findOrFail(auth()->id());

        $appleUrl = null;
        if ($this->appleWallet->isConfigured()) {
            // The browser that opens the pass has no bearer token, hence the short-lived
            // signed URL. Signed relative so a TLS proxy can't break the signature.
            $appleUrl = rtrim(config('app.url'), '/').URL::temporarySignedRoute(
                'api.wallet.apple', now()->addMinutes(5), ['user' => $user->id], absolute: false
            );
        }

        $google = $this->googleWallet->isConfigured()
            ? rescue(fn () => $this->googleWallet->card($user))
            : null;

        return $this->apiResponse([
            'google_url' => $google['url'] ?? null,
            'google_added' => $google['added'] ?? false,
            'apple_url' => $appleUrl,
            'apple_added' => AppleWalletRegistration::where('user_id', $user->id)->exists(),
        ]);
    }

    public function applePass(User $user)
    {
        abort_unless($this->appleWallet->isConfigured(), 404);

        return $this->appleWallet->download($user);
    }
}
