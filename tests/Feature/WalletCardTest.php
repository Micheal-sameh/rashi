<?php

namespace Tests\Feature;

use App\Jobs\SyncGoogleWalletCard;
use App\Models\Setting;
use App\Models\User;
use App\Services\AppleWalletService;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use ZipArchive;

class WalletCardTest extends TestCase
{
    use \Tests\Concerns\CreatesRoleUsers, RefreshDatabase;

    private array $tempFiles = [];

    protected function tearDown(): void
    {
        array_map('unlink', $this->tempFiles);
        parent::tearDown();
    }

    public function test_unconfigured_platforms_return_no_links(): void
    {
        config(['wallet.google.issuer_id' => null, 'wallet.apple.pass_type_identifier' => null]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/wallet/card')
            ->assertOk()
            ->assertJsonPath('data.google_url', null)
            ->assertJsonPath('data.apple_url', null);
    }

    public function test_google_card_holds_the_name_and_tayo_balance_and_the_link_stays_short(): void
    {
        [$private, $public] = $this->keyPair();
        config([
            'app.url' => 'https://rashiwrafi.avarewase.com',
            'wallet.google.issuer_id' => '3388000000012345678',
            'wallet.google.service_account_path' => $this->tempFile(json_encode([
                'client_email' => 'wallet-issuer@rashi-production.iam.gserviceaccount.com', 'private_key' => $private,
            ])),
        ]);
        // No card yet: PATCH is a 404, so the class and object get created.
        Http::fake(fn ($request) => match (true) {
            str_contains($request->url(), 'oauth2') => Http::response(['access_token' => 'token']),
            $request->method() === 'PATCH' => Http::response([], 404),
            default => Http::response([]),
        });
        $user = User::factory()->create(['name' => 'مينا عبدالمسيح اسكندر ميخائيل']);
        $user->forceFill(['score' => 340, 'points' => 12])->save();
        Sanctum::actingAs($user);

        $url = $this->getJson('/api/wallet/card')->assertOk()->json('data.google_url');

        $this->assertLessThan(1800, strlen($url));
        $claims = JWT::decode(basename($url), new Key($public, 'RS256'));
        $this->assertSame("3388000000012345678.rashi_card_{$user->cardCode()}", $claims->payload->genericObjects[0]->id);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/genericObject')
            && $request['subheader']['defaultValue']['value'] === 'مينا عبدالمسيح اسكندر ميخائيل'
            && $request['header']['defaultValue']['value'] === '⭐ 12 طايو'
            && $request['heroImage']['sourceUri']['uri'] === 'https://rashiwrafi.avarewase.com/wallet/banner.png');
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/genericClass')
            && $request['multipleDevicesAndHoldersAllowedStatus'] === 'ONE_USER_ALL_DEVICES');
        // A card made while it still had text under the QR code gets it cleared.
        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && array_key_exists('alternateText', $request['barcode'])
            && $request['barcode']['alternateText'] === null
            && $request['barcode']['value'] === $user->cardCode());
    }

    public function test_sync_locks_an_existing_card_class_to_one_account(): void
    {
        [$private] = $this->keyPair();
        config([
            'wallet.google.issuer_id' => '123',
            'wallet.google.service_account_path' => $this->tempFile(json_encode([
                'client_email' => 'w@example.test', 'private_key' => $private,
            ])),
        ]);
        Http::fake(fn ($request) => Http::response(['access_token' => 'token']));
        User::factory()->create()->cardCode();

        $this->artisan('wallet:sync')->assertSuccessful();

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_ends_with($request->url(), '/genericClass/123.rashi_points_locked')
            && $request['multipleDevicesAndHoldersAllowedStatus'] === 'ONE_USER_ALL_DEVICES');
    }

    public function test_sync_creates_the_locked_class_when_google_has_none(): void
    {
        [$private] = $this->keyPair();
        config([
            'wallet.google.issuer_id' => '123',
            'wallet.google.service_account_path' => $this->tempFile(json_encode([
                'client_email' => 'w@example.test', 'private_key' => $private,
            ])),
        ]);
        Http::fake(fn ($request) => match (true) {
            str_contains($request->url(), 'oauth2') => Http::response(['access_token' => 'token']),
            $request->method() === 'PATCH' => Http::response([], 404),
            default => Http::response([]),
        });
        User::factory()->create()->cardCode();

        $this->artisan('wallet:sync')->assertSuccessful();

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && ($request->data()['id'] ?? null) === '123.rashi_points_locked'
            && $request['multipleDevicesAndHoldersAllowedStatus'] === 'ONE_USER_ALL_DEVICES');
    }

    public function test_a_card_made_before_the_locked_class_stays_in_its_own(): void
    {
        [$private, $public] = $this->keyPair();
        config([
            'wallet.google.issuer_id' => '123',
            'wallet.google.service_account_path' => $this->tempFile(json_encode([
                'client_email' => 'w@example.test', 'private_key' => $private,
            ])),
        ]);
        Http::fake(fn ($request) => str_contains($request->url(), 'oauth2')
            ? Http::response(['access_token' => 'token'])
            : Http::response(['classId' => '123.rashi_points', 'hasUsers' => true]));
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/wallet/card')->assertOk()->assertJsonPath('data.google_added', true);

        $claims = JWT::decode(basename($response->json('data.google_url')), new Key($public, 'RS256'));
        $this->assertSame('123.rashi_points', $claims->payload->genericObjects[0]->classId);
        Http::assertNotSent(fn ($request) => $request->method() === 'PATCH' && isset($request['classId']));
    }

    public function test_a_google_outage_only_hides_the_google_link(): void
    {
        [$private] = $this->keyPair();
        config([
            'wallet.google.issuer_id' => '123',
            'wallet.google.service_account_path' => $this->tempFile(json_encode([
                'client_email' => 'w@example.test', 'private_key' => $private,
            ])),
        ]);
        Http::fake(['*' => Http::response([], 500)]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/wallet/card')->assertOk()->assertJsonPath('data.google_url', null);
    }

    public function test_apple_link_downloads_a_signed_pass_and_rejects_tampering(): void
    {
        $this->configureApple();
        $user = User::factory()->create();
        $user->forceFill(['score' => 75, 'points' => 20])->save();
        Sanctum::actingAs($user);

        $url = $this->getJson('/api/wallet/card')->assertOk()->json('data.apple_url');
        $path = str_replace(rtrim(config('app.url'), '/'), '', $url);

        $response = $this->get($path)->assertOk()->assertHeader('Content-Type', 'application/vnd.apple.pkpass');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($this->tempFile($response->getContent())));
        $pass = json_decode($zip->getFromName('pass.json'), true);
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $this->assertSame('⭐ 20 طايو', $pass['storeCard']['headerFields'][0]['value']);
        $this->assertTrue($pass['sharingProhibited']);
        $this->assertSame($user->name, $pass['storeCard']['secondaryFields'][0]['value']);
        foreach (['pass.json', 'icon.png', 'strip@2x.png'] as $file) {
            $this->assertSame(sha1($zip->getFromName($file)), $manifest[$file]);
        }
        $this->assertNotEmpty($zip->getFromName('signature'));
        $zip->close();

        $other = User::factory()->create();
        $this->get(str_replace("/apple/{$user->id}?", "/apple/{$other->id}?", $path))->assertForbidden();
    }

    public function test_apple_registration_marks_the_card_as_added_until_removed(): void
    {
        $this->configureApple();
        config(['app.url' => 'https://rashiwrafi.avarewase.com']);
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $pass = app(AppleWalletService::class)->passData($user);
        $this->assertSame('https://rashiwrafi.avarewase.com/api/wallet/apple-service', $pass['webServiceURL']);
        $url = "/api/wallet/apple-service/v1/devices/device1/registrations/pass.test.rashi/{$pass['serialNumber']}";
        $auth = ['Authorization' => "ApplePass {$pass['authenticationToken']}"];

        $this->getJson('/api/wallet/card')->assertJsonPath('data.apple_added', false);

        $this->postJson($url, ['pushToken' => 'abc'], ['Authorization' => 'ApplePass wrong'])->assertUnauthorized();
        $this->postJson($url, ['pushToken' => 'abc'], $auth)->assertCreated();
        $this->postJson($url, ['pushToken' => 'abc'], $auth)->assertOk();
        $this->getJson('/api/wallet/card')->assertJsonPath('data.apple_added', true);

        $this->deleteJson($url, [], $auth)->assertOk();
        $this->getJson('/api/wallet/card')->assertJsonPath('data.apple_added', false);
    }

    public function test_google_reports_a_saved_card_as_added(): void
    {
        [$private] = $this->keyPair();
        config([
            'wallet.google.issuer_id' => '123',
            'wallet.google.service_account_path' => $this->tempFile(json_encode([
                'client_email' => 'w@example.test', 'private_key' => $private,
            ])),
        ]);
        Http::fake(fn ($request) => Http::response(['access_token' => 'token', 'hasUsers' => true]));
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/wallet/card')->assertJsonPath('data.google_added', true);
    }

    public function test_a_tayo_change_updates_the_saved_google_card(): void
    {
        $this->configureGoogle();
        Http::fake(fn () => Http::response(['access_token' => 'token']));
        $user = User::factory()->create();
        $user->cardCode();

        $user->increment('points', 30);

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && $request['header']['defaultValue']['value'] === '⭐ 30 طايو');
    }

    public function test_only_tayo_changes_queue_a_card_update(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create();
        Queue::fake();

        $user->increment('score', 5);
        Queue::assertNotPushed(SyncGoogleWalletCard::class);

        $user->increment('points', 5);
        Queue::assertPushed(SyncGoogleWalletCard::class, fn ($job) => $job->userId === $user->id);
    }

    public function test_members_without_a_card_are_left_alone(): void
    {
        $this->configureGoogle();
        Http::fake();
        $user = User::factory()->create();

        $user->increment('points', 30);
        $this->artisan('wallet:sync')->expectsOutput('Updated 0 cards, 0 failed.')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_wallet_sync_updates_cards_google_has_and_creates_none(): void
    {
        $this->configureGoogle();
        $saved = User::factory()->create();
        $missing = User::factory()->create();
        $saved->cardCode();
        $code = $missing->cardCode();
        Http::fake(fn ($request) => str_contains($request->url(), $code)
            ? Http::response([], 404)
            : Http::response(['access_token' => 'token']));

        $this->artisan('wallet:sync')->expectsOutput('Updated 1 cards, 0 failed.')->assertSuccessful();

        Http::assertNotSent(fn ($request) => $request->method() === 'POST' && str_contains($request->url(), 'walletobjects'));
    }

    public function test_the_card_qr_setting_hides_and_brings_back_the_code(): void
    {
        $this->configureGoogle();
        Http::fake(fn () => Http::response(['access_token' => 'token']));
        $user = User::factory()->create();
        $code = $user->cardCode();
        $setting = Setting::where('name', 'card_qr')->firstOrFail();
        Sanctum::actingAs($user);
        $this->postJson('/api/wallet/qr', ['pin' => '1234'])->assertOk();

        $setting->update(['value' => '0']);

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && array_key_exists('barcode', $request->data()) && $request['barcode'] === null);
        $this->postJson('/api/wallet/qr', ['pin' => '1234'])->assertOk()->assertJsonPath('data.qr_svg', null);
        $this->postJson('/api/wallet/qr', ['pin' => '9999'])->assertStatus(422);
        $this->assertArrayNotHasKey('barcodes', app(AppleWalletService::class)->passData($user));

        $setting->update(['value' => '1']);

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && ($request['barcode']['value'] ?? null) === $code);
        $this->assertStringContainsString('<svg', $this->postJson('/api/wallet/qr', ['pin' => '1234'])->json('data.qr_svg'));
    }

    public function test_an_admin_switches_the_card_qr_on_the_settings_page(): void
    {
        $admin = $this->makeAdmin();
        $setting = Setting::where('name', 'card_qr')->firstOrFail();
        $this->actingAs($admin, 'web')->get('/admin/settings')->assertOk()->assertSee('name="settings['.$setting->id.'][value]"', false);

        $this->put('/admin/settings', ['settings' => [$setting->id => ['value' => 'no']]])->assertSessionHasErrors();
        $this->put('/admin/settings', ['settings' => [$setting->id => ['value' => '0']]])->assertSessionHasNoErrors();

        $this->assertFalse(Setting::cardQrVisible());
    }

    private function configureGoogle(): void
    {
        [$private] = $this->keyPair();
        config([
            'wallet.google.issuer_id' => '123',
            'wallet.google.service_account_path' => $this->tempFile(json_encode([
                'client_email' => 'w@example.test', 'private_key' => $private,
            ])),
        ]);
    }

    private function configureApple(): void
    {
        [$private] = $this->keyPair();
        $options = $this->opensslOptions();
        $key = openssl_pkey_get_private($private);
        $cert = openssl_csr_sign(openssl_csr_new(['commonName' => 'test'], $key, $options), null, $key, 1, $options);
        openssl_pkcs12_export($cert, $p12, $key, 'secret');
        // Stands in for Apple's WWDR intermediate, which must differ from the signer.
        $intermediate = openssl_csr_sign(openssl_csr_new(['commonName' => 'intermediate'], $key, $options), null, $key, 1, $options, 2);
        openssl_x509_export($intermediate, $pem);

        config([
            'wallet.apple.pass_type_identifier' => 'pass.test.rashi',
            'wallet.apple.team_identifier' => 'TEAM123456',
            'wallet.apple.certificate_path' => $this->tempFile($p12),
            'wallet.apple.certificate_password' => 'secret',
            'wallet.apple.wwdr_certificate_path' => $this->tempFile($pem),
        ]);
    }

    private function keyPair(): array
    {
        $options = $this->opensslOptions();
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $private, null, $options);

        return [$private, openssl_pkey_get_details($key)['key']];
    }

    /** Windows PHP needs to be told where openssl.cnf is. */
    private function opensslOptions(): array
    {
        $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'digest_alg' => 'sha256'];
        $config = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';

        return is_file($config) ? $options + ['config' => $config] : $options;
    }

    private function tempFile(string $content): string
    {
        $this->tempFiles[] = $path = tempnam(sys_get_temp_dir(), 'wallet');
        file_put_contents($path, $content);

        return $path;
    }

    public function test_card_qr_holds_only_the_code_and_saved_links_still_work(): void
    {
        $member = User::factory()->create();
        // The link on cards saved before the QR held the code alone.
        $path = '/admin/bonus-penalties/create?card='.$member->cardCode();
        $this->assertSame(32, strlen($member->cardCode()));
        $this->assertSame($member->cardCode(), User::findOrFail($member->id)->cardCode(), 'the code must not change');
        $this->assertArrayNotHasKey('card_code', $member->toArray());
        // The QR holds the code alone, so scanning it opens no web page.
        $this->assertSame($member->cardCode(), app(AppleWalletService::class)->passData($member)['barcodes'][0]['message']);
        $this->assertSame($member->cardCode(), app(\App\Services\GoogleWalletService::class)->object($member)['barcode']['value']);

        $this->get($path)->assertRedirect();
        $this->actingAs($this->makeUser(), 'web')->get($path)->assertForbidden();
        $this->actingAs($this->makeAdmin(), 'web')->get($path)
            ->assertRedirect(route('redeem.show', ['card' => $member->cardCode()]));
        $this->get($path.'&manual=1')
            ->assertOk()
            ->assertSee('value="'.$member->id.'" selected', false);

        // A card saved before the dashboard moved under /admin.
        $this->get('/bonus-penalties/create?card='.$member->cardCode())
            ->assertRedirect('/admin/bonus-penalties/create?card='.$member->cardCode());

        // A code that matches nobody selects nobody.
        $this->get('/admin/bonus-penalties/create?card=unknown&manual=1')
            ->assertOk()
            ->assertDontSee('value="'.$member->id.'" selected', false);
    }
}
