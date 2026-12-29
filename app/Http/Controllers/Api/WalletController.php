<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\CardPinRequest;
use App\Models\AppleWalletRegistration;
use App\Models\Setting;
use App\Models\User;
use App\Services\AppleWalletService;
use App\Services\GoogleWalletService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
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

    /** Wrong PINs allowed before the card locks, and for how long. */
    private const PIN_TRIES = 5;

    private const PIN_LOCK_SECONDS = 900;

    /** Whether the member has to enter their card PIN, or choose one first. */
    public function pin()
    {
        return $this->apiResponse(['has_pin' => User::findOrFail(auth()->id())->card_pin !== null]);
    }

    /**
     * The QR code on the in-app card, for phones without a wallet. It holds the
     * same card code as the wallet cards, always for the signed-in member only,
     * and only for their card PIN. The first PIN sent becomes theirs.
     */
    public function qr(CardPinRequest $request)
    {
        // One guess at a time: the file cache cannot count parallel ones.
        try {
            return Cache::lock('card-pin-lock:'.auth()->id(), 10)->block(5, fn () => $this->checkPin($request));
        } catch (LockTimeoutException) {
            return $this->apiErrorResponse(__('messages.card_pin_locked', ['minutes' => 1]), 429);
        }
    }

    private function checkPin(CardPinRequest $request)
    {
        $user = User::findOrFail(auth()->id());
        $attempts = "card-pin:{$user->id}";

        // Counted before the check, so requests sent together cannot slip past it.
        if (RateLimiter::hit($attempts, self::PIN_LOCK_SECONDS) > self::PIN_TRIES) {
            $minutes = (int) ceil(RateLimiter::availableIn($attempts) / 60);

            return $this->apiErrorResponse(__('messages.card_pin_locked', ['minutes' => $minutes]), 429);
        }

        if ($user->card_pin === null) {
            $user->forceFill(['card_pin' => Hash::make($request->validated('pin'))])->save();
        } elseif (! Hash::check($request->validated('pin'), $user->card_pin)) {
            // Not 401: the apps would take that for an expired session and send it again.
            return $this->apiErrorResponse(__('messages.card_pin_wrong'), 422);
        }

        RateLimiter::clear($attempts);

        // Switched off in the settings: the card still opens, without a code.
        if (! Setting::cardQrVisible()) {
            return $this->apiResponse(['qr_svg' => null]);
        }
        $writer = new Writer(new ImageRenderer(new RendererStyle(300, 2), new SvgImageBackEnd));

        return $this->apiResponse(['qr_svg' => $writer->writeString($user->cardCode())]);
    }

    public function applePass(User $user)
    {
        abort_unless($this->appleWallet->isConfigured(), 404);

        return $this->appleWallet->download($user);
    }
}
