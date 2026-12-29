<?php

namespace App\Http\Controllers\Api;

use App\Models\AppleWalletRegistration;
use App\Models\User;
use App\Services\AppleWalletService;
use Illuminate\Http\Request;

/**
 * The part of Apple's PassKit web service that tells us whether a pass is in a
 * wallet: iOS calls these when the user adds or removes it. Status codes and the
 * "ApplePass <token>" header are dictated by Apple.
 */
class AppleWalletDeviceController extends BaseController
{
    /** Devices one member's pass can report being on. */
    private const PER_USER = 10;

    public function __construct(protected AppleWalletService $appleWallet) {}

    public function register(Request $request, string $device, string $passType, string $serial)
    {
        $user = $this->authorizedUser($request, $passType, $serial);
        $data = $request->validate(['pushToken' => 'required|string|max:255']);

        $registration = AppleWalletRegistration::updateOrCreate(
            ['user_id' => $user->id, 'device_library_identifier' => $device],
            ['push_token' => $data['pushToken']],
        );

        $registration->touch();

        $keep = AppleWalletRegistration::where('user_id', $user->id)
            ->orderByDesc('updated_at')->orderByDesc('id')->limit(self::PER_USER)->pluck('id');
        AppleWalletRegistration::where('user_id', $user->id)->whereNotIn('id', $keep)->delete();

        return response()->noContent($registration->wasRecentlyCreated ? 201 : 200);
    }

    public function unregister(Request $request, string $device, string $passType, string $serial)
    {
        $user = $this->authorizedUser($request, $passType, $serial);

        AppleWalletRegistration::where('user_id', $user->id)
            ->where('device_library_identifier', $device)
            ->delete();

        return response()->noContent(200);
    }

    private function authorizedUser(Request $request, string $passType, string $serial): User
    {
        $given = (string) $request->header('Authorization');

        abort_unless(
            $passType === config('wallet.apple.pass_type_identifier')
                && hash_equals('ApplePass '.$this->appleWallet->authenticationToken($serial), $given),
            401
        );

        return User::where('card_code', $this->appleWallet->cardCodeFromSerial($serial))->firstOrFail();
    }
}
