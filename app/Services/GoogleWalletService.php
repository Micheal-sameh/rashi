<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GoogleWalletService
{
    private const SCOPE = 'https://www.googleapis.com/auth/wallet_object.issuer';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    /** A card belongs to the first Google account that saves it, on all its devices. */
    private const CLASS_RULES = ['multipleDevicesAndHoldersAllowedStatus' => 'ONE_USER_ALL_DEVICES'];

    private const API_URL = 'https://walletobjects.googleapis.com/walletobjects/v1';

    public function isConfigured(): bool
    {
        return filled(config('wallet.google.issuer_id'))
            && is_file((string) config('wallet.google.service_account_path'));
    }

    /**
     * "Add to Google Wallet" link, and whether someone already saved the card.
     *
     * The card is written through the REST API first, so the link only has to
     * carry its id (Google truncates long links, and Arabic text is long once
     * encoded), and a card that was already saved gets the current points.
     */
    public function card(User $user): array
    {
        $key = $this->serviceAccount();
        $object = $this->object($user);

        $added = $this->upsert($key, $object);

        $jwt = JWT::encode([
            'iss' => $key['client_email'],
            'aud' => 'google',
            'typ' => 'savetowallet',
            'iat' => now()->timestamp,
            'payload' => [
                'genericObjects' => [['id' => $object['id'], 'classId' => $object['classId']]],
            ],
        ], $key['private_key'], 'RS256');

        return ['url' => 'https://pay.google.com/gp/v/save/'.$jwt, 'added' => $added];
    }

    /** Brings an existing card up to date. Returns false if the member has no card. */
    public function refresh(User $user): bool
    {
        // Members without a card code never had a card made; no need to ask Google.
        if (! $user->card_code) {
            return false;
        }

        return $this->patch($this->api($this->serviceAccount()), $this->object($user)) !== null;
    }

    /**
     * Puts CLASS_RULES on a class made before them: creating one that exists
     * changes nothing.
     */
    public function lockClass(): void
    {
        $id = config('wallet.google.issuer_id').'.rashi_points';
        $response = $this->api($this->serviceAccount())
            ->patch(self::API_URL."/genericClass/{$id}", self::CLASS_RULES);

        // 404: no card was made yet, and the class will be created with them.
        if ($response->status() !== 404) {
            $response->throw();
        }
    }

    /** Marks the card saved under this code as no longer in use. */
    public function deactivate(string $cardCode): void
    {
        $id = config('wallet.google.issuer_id').".rashi_card_{$cardCode}";
        $response = $this->api($this->serviceAccount())
            ->patch(self::API_URL."/genericObject/{$id}", ['state' => 'INACTIVE', 'barcode' => null]);

        // 404: this member never made a Google card.
        if ($response->status() !== 404) {
            $response->throw();
        }
    }

    public function object(User $user): array
    {
        $issuer = config('wallet.google.issuer_id');
        $text = fn (string $value) => ['defaultValue' => ['language' => 'ar', 'value' => $value]];
        // Not asset(): behind a TLS proxy it can produce http:// links, which Google rejects.
        $image = fn (string $path) => ['sourceUri' => ['uri' => rtrim(config('app.url'), '/').'/'.$path]];
        $tayo = (int) $user->points;

        return [
            'id' => "{$issuer}.rashi_card_{$user->cardCode()}",
            'classId' => "{$issuer}.rashi_points",
            'state' => 'ACTIVE',
            'cardTitle' => $text(config('wallet.organization_name')),
            // subheader and header are what a generic card shows on its front.
            'subheader' => $text($user->name),
            'header' => $text("⭐ {$tayo} طايو"),
            // A servant scans this and enters the code on the redeem page.
            // Null takes the code off a card that is already saved.
            'barcode' => Setting::cardQrVisible() ? ['type' => 'QR_CODE', 'value' => $user->cardCode()] : null,
            'logo' => $image('wallet/logo.png'),
            'heroImage' => $image('wallet/banner.png'),
            'hexBackgroundColor' => '#c8553d',
        ];
    }

    /** Returns Google's hasUsers flag: true once the card has been saved to a wallet. */
    private function upsert(array $key, array $object): bool
    {
        $api = $this->api($key);

        if ($response = $this->patch($api, $object)) {
            return (bool) $response->json('hasUsers');
        }

        // First card for this user. The shared class may already exist (409).
        $class = $api->post(self::API_URL.'/genericClass', ['id' => $object['classId'], ...self::CLASS_RULES]);
        if ($class->status() !== 409) {
            $class->throw();
        }

        $api->post(self::API_URL.'/genericObject', array_filter($object))->throw();

        return false;
    }

    /** Null when Google has no card with this id. */
    private function patch(PendingRequest $api, array $object): ?Response
    {
        // A patch keeps whatever it leaves out, so the old text under the QR code is
        // cleared with null.
        if ($object['barcode']) {
            $object['barcode']['alternateText'] = null;
        }
        $response = $api->patch(self::API_URL."/genericObject/{$object['id']}", $object);

        return $response->status() === 404 ? null : $response->throw();
    }

    private function api(array $key): PendingRequest
    {
        $now = now()->timestamp;

        $assertion = JWT::encode([
            'iss' => $key['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ], $key['private_key'], 'RS256');

        $token = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ])->throw()->json('access_token');

        return Http::withToken($token)->timeout(10);
    }

    private function serviceAccount(): array
    {
        return json_decode(file_get_contents(config('wallet.google.service_account_path')), true, flags: JSON_THROW_ON_ERROR);
    }
}
