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

    /**
     * Google refuses to add CLASS_RULES to a class once cards were saved from
     * it, so they come with a class of their own. Cards made before stay in the
     * old one.
     */
    private const CLASS_NAME = 'rashi_points_locked';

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

        $saved = $this->upsert($key, $object);

        $jwt = JWT::encode([
            'iss' => $key['client_email'],
            'aud' => 'google',
            'typ' => 'savetowallet',
            'iat' => now()->timestamp,
            'payload' => [
                // A card made before CLASS_NAME is linked with the class it is in.
                'genericObjects' => [['id' => $object['id'], 'classId' => $saved['classId'] ?? $object['classId']]],
            ],
        ], $key['private_key'], 'RS256');

        return ['url' => 'https://pay.google.com/gp/v/save/'.$jwt, 'added' => (bool) ($saved['hasUsers'] ?? false)];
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

    /** Makes the card class with CLASS_RULES, or puts them on the one there is. */
    public function lockClass(): void
    {
        $api = $this->api($this->serviceAccount());
        $response = $api->patch(self::API_URL.'/genericClass/'.$this->classId(), self::CLASS_RULES);

        if ($response->status() === 404) {
            $this->createClass($api);

            return;
        }

        $response->throw();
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
            'classId' => $this->classId(),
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

    private function classId(): string
    {
        return config('wallet.google.issuer_id').'.'.self::CLASS_NAME;
    }

    private function createClass(PendingRequest $api): void
    {
        $response = $api->post(self::API_URL.'/genericClass', ['id' => $this->classId(), ...self::CLASS_RULES]);

        // 409: it is there already.
        if ($response->status() !== 409) {
            $response->throw();
        }
    }

    /**
     * Writes the card. Returns Google's copy of one that already existed, whose
     * hasUsers is true once it has been saved to a wallet, or null for a new one.
     */
    private function upsert(array $key, array $object): ?array
    {
        $api = $this->api($key);

        if ($response = $this->patch($api, $object)) {
            return $response->json() ?? [];
        }

        // First card for this user.
        $this->createClass($api);

        $api->post(self::API_URL.'/genericObject', array_filter($object))->throw();

        return null;
    }

    /** Null when Google has no card with this id. */
    private function patch(PendingRequest $api, array $object): ?Response
    {
        // A patch keeps whatever it leaves out, so the old text under the QR code is
        // cleared with null.
        if ($object['barcode']) {
            $object['barcode']['alternateText'] = null;
        }
        $id = $object['id'];
        // A card stays in the class it was made in.
        unset($object['classId']);
        $response = $api->patch(self::API_URL."/genericObject/{$id}", $object);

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
