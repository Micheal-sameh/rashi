<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use App\Services\QrCodeCredentialsService;
use App\Services\RefreshTokenService;
use Avarewase\SsoClient\Client\AvarewaseClient;
use Avarewase\SsoClient\DataObjects\AvarewaseTokens;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use Avarewase\SsoClient\Exceptions\AvarewaseConnectionException;
use Avarewase\SsoClient\Exceptions\AvarewaseTokenException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/**
 * End-to-end coverage of the three SSO entry points: the admin web login
 * callback, the mobile token-exchange endpoint, and the back-channel logout
 * webhook. The SSO server itself is faked by mocking AvarewaseClient.
 */
class SsoAuthFlowTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    protected const MOBILE_CLIENT_ID = 'mobile-client-id';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        config([
            'avarewase-sso.base_url' => 'https://auth.example.test',
            'avarewase-sso.client_id' => 'rashi-web-client',
            'avarewase-sso.redirect_uri' => 'https://rashi.test/auth/login/avarewase/callback',
            'avarewase-sso.allowed_audiences' => [self::MOBILE_CLIENT_ID],
            'avarewase-sso.logout_webhook.secret' => 'webhook-secret',
        ]);
    }

    protected function userInfo(array $overrides = []): AvarewaseUserInfo
    {
        return AvarewaseUserInfo::fromResponse($overrides + [
            'sub' => 'sub-'.Str::random(8),
            'name' => 'Sso Person',
            'email_verified' => false,
            'membership_code' => 'MC'.random_int(100000, 999999),
        ]);
    }

    protected function tokens(): AvarewaseTokens
    {
        return new AvarewaseTokens('sso-access-token', 'sso-refresh-token', 'Bearer', 3600);
    }

    /** An unsigned JWT-shaped token carrying the given `aud` claim. */
    protected function jwtFor(string|array $aud): string
    {
        $encode = fn (array $part) => rtrim(strtr(base64_encode(json_encode($part)), '+/', '-_'), '=');

        return $encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$encode(['aud' => $aud, 'sub' => 'x']).'.signature';
    }

    /** Fakes a successful code exchange that resolves to the given identity. */
    protected function fakeSsoCallback(AvarewaseUserInfo $info): void
    {
        $this->mock(AvarewaseClient::class, function (MockInterface $mock) use ($info) {
            $mock->shouldReceive('exchangeCodeForTokens')->with('auth-code', 'the-verifier')->andReturn($this->tokens());
            $mock->shouldReceive('userInfo')->with('sso-access-token')->andReturn($info);
        });
    }

    protected function callbackWithState(string $sessionState = 'the-state', string $queryState = 'the-state')
    {
        return $this->withSession([
            'avarewase_sso.state' => $sessionState,
            'avarewase_sso.code_verifier' => 'the-verifier',
        ])->get(route('avarewase.callback', ['code' => 'auth-code', 'state' => $queryState]));
    }

    // ---------------------------------------------------------------
    // Web admin login
    // ---------------------------------------------------------------

    public function test_redirect_sends_admin_to_the_sso_with_pkce_and_stores_state(): void
    {
        $response = $this->get(route('avarewase.login'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://auth.example.test/oauth/authorize?', $location);
        $this->assertSame('rashi-web-client', $query['client_id']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame(session('avarewase_sso.state'), $query['state']);
        $this->assertNotEmpty(session('avarewase_sso.code_verifier'));
    }

    public function test_callback_with_mismatched_state_redirects_to_login_instead_of_erroring(): void
    {
        $this->mock(AvarewaseClient::class, fn (MockInterface $mock) => $mock->shouldNotReceive('exchangeCodeForTokens'));

        $this->callbackWithState('the-state', 'forged-state')
            ->assertRedirect(route('loginPage'))
            ->assertSessionHasErrors(['membership_code' => __('messages.sso_session_expired')]);

        $this->assertGuest();
    }

    public function test_callback_without_a_stored_state_redirects_to_login(): void
    {
        $this->mock(AvarewaseClient::class, fn (MockInterface $mock) => $mock->shouldNotReceive('exchangeCodeForTokens'));

        $this->get(route('avarewase.callback', ['code' => 'auth-code', 'state' => 'anything']))
            ->assertRedirect(route('loginPage'))
            ->assertSessionHasErrors('membership_code');

        $this->assertGuest();
    }

    public function test_callback_logs_in_an_admin_linked_to_the_sso_identity(): void
    {
        $admin = $this->makeAdmin(['avarewase_sub' => 'admin-sub']);
        $this->fakeSsoCallback($this->userInfo(['sub' => 'admin-sub', 'membership_code' => $admin->membership_code]));

        $this->callbackWithState()->assertRedirect(route('competitions.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_callback_rejects_a_non_admin_user(): void
    {
        $user = $this->makeUser(['avarewase_sub' => 'user-sub']);
        $this->fakeSsoCallback($this->userInfo(['sub' => 'user-sub', 'membership_code' => $user->membership_code]));

        $this->callbackWithState()
            ->assertRedirect(route('loginPage'))
            ->assertSessionHasErrors(['membership_code' => __('messages.unauthorized')]);

        $this->assertGuest();
    }

    public function test_callback_rejects_an_unknown_identity_without_provisioning_it(): void
    {
        $info = $this->userInfo();
        $this->fakeSsoCallback($info);

        $this->callbackWithState()->assertRedirect(route('loginPage'))->assertSessionHasErrors('membership_code');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['avarewase_sub' => $info->sub]);
    }

    public function test_callback_reports_an_unreachable_sso(): void
    {
        $this->mock(AvarewaseClient::class, function (MockInterface $mock) {
            $mock->shouldReceive('exchangeCodeForTokens')->andThrow(new AvarewaseConnectionException('down'));
        });

        $this->callbackWithState()
            ->assertRedirect(route('loginPage'))
            ->assertSessionHasErrors(['membership_code' => __('messages.sso_unavailable')]);
    }

    public function test_callback_rejects_a_code_the_sso_refuses(): void
    {
        $this->mock(AvarewaseClient::class, function (MockInterface $mock) {
            $mock->shouldReceive('exchangeCodeForTokens')->andThrow(new AvarewaseTokenException('invalid_grant'));
        });

        $this->callbackWithState()
            ->assertRedirect(route('loginPage'))
            ->assertSessionHasErrors(['membership_code' => __('auth.failed')]);

        $this->assertGuest();
    }

    // ---------------------------------------------------------------
    // Mobile token exchange
    // ---------------------------------------------------------------

    protected function fakeMobileUserInfo(string $accessToken, AvarewaseUserInfo|\Throwable $result): void
    {
        $this->mock(AvarewaseClient::class, function (MockInterface $mock) use ($accessToken, $result) {
            $expectation = $mock->shouldReceive('userInfo')->with($accessToken);
            $result instanceof \Throwable ? $expectation->andThrow($result) : $expectation->andReturn($result);
        });
    }

    public function test_mobile_sso_login_issues_access_and_refresh_tokens(): void
    {
        $token = $this->jwtFor(self::MOBILE_CLIENT_ID);
        $info = $this->userInfo();
        $this->fakeMobileUserInfo($token, $info);

        $response = $this->postJson('/api/auth/sso/login', ['access_token' => $token, 'device_type' => 'android']);

        $response->assertOk()->assertJsonStructure(['data' => ['token', 'refresh_token', 'user']]);

        $user = User::query()->where('avarewase_sub', $info->sub)->firstOrFail();
        $this->assertSame($info->membershipCode, $user->membership_code);
        $this->assertSame(1, $user->tokens()->count());
        $this->assertDatabaseHas('refresh_tokens', ['user_id' => $user->id, 'device_type' => 'android']);
    }

    public function test_mobile_sso_login_accepts_an_audience_list_containing_the_mobile_client(): void
    {
        $token = $this->jwtFor(['some-other-client', self::MOBILE_CLIENT_ID]);
        $this->fakeMobileUserInfo($token, $this->userInfo());

        $this->postJson('/api/auth/sso/login', ['access_token' => $token])->assertOk();
    }

    public function test_mobile_sso_login_rejects_a_token_issued_to_another_client(): void
    {
        $token = $this->jwtFor('some-other-client');
        $info = $this->userInfo();
        $this->fakeMobileUserInfo($token, $info);

        $this->postJson('/api/auth/sso/login', ['access_token' => $token])->assertStatus(401);

        $this->assertDatabaseMissing('users', ['avarewase_sub' => $info->sub]);
    }

    public function test_mobile_sso_login_rejects_everything_when_no_audiences_are_configured(): void
    {
        config(['avarewase-sso.allowed_audiences' => []]);
        $token = $this->jwtFor(self::MOBILE_CLIENT_ID);
        $this->fakeMobileUserInfo($token, $this->userInfo());

        $this->postJson('/api/auth/sso/login', ['access_token' => $token])->assertStatus(401);
    }

    public function test_mobile_sso_login_rejects_a_token_the_sso_refuses(): void
    {
        $token = $this->jwtFor(self::MOBILE_CLIENT_ID);
        $this->fakeMobileUserInfo($token, new AvarewaseTokenException('expired'));

        $this->postJson('/api/auth/sso/login', ['access_token' => $token])->assertStatus(401);
    }

    public function test_mobile_sso_login_reports_an_unreachable_sso(): void
    {
        $token = $this->jwtFor(self::MOBILE_CLIENT_ID);
        $this->fakeMobileUserInfo($token, new AvarewaseConnectionException('down'));

        $this->postJson('/api/auth/sso/login', ['access_token' => $token])->assertStatus(503);
    }

    public function test_mobile_sso_login_returns_422_when_the_identity_cannot_be_provisioned(): void
    {
        $token = $this->jwtFor(self::MOBILE_CLIENT_ID);
        $this->fakeMobileUserInfo($token, $this->userInfo(['membership_code' => null]));

        $this->postJson('/api/auth/sso/login', ['access_token' => $token])->assertStatus(422);
    }

    // ---------------------------------------------------------------
    // Back-channel logout webhook
    // ---------------------------------------------------------------

    protected function postWebhook(array $payload, ?string $signature = null)
    {
        $body = json_encode($payload + [
            'client_id' => 'rashi-web-client',
            'event' => 'user.access_revoked',
            'revoked_at' => now()->toIso8601String(),
            'nonce' => Str::uuid()->toString(),
        ]);

        return $this->call('POST', '/login/avarewase/logout-webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SSO_SIGNATURE' => $signature ?? 'sha256='.hash_hmac('sha256', $body, 'webhook-secret'),
        ], $body);
    }

    public function test_access_revoked_webhook_revokes_refresh_and_sanctum_tokens(): void
    {
        $user = $this->makeUser(['avarewase_sub' => 'revoked-sub']);
        $other = $this->makeUser(['avarewase_sub' => 'other-sub']);
        $refreshTokens = app(RefreshTokenService::class);

        $refreshTokens->createForUser($user, 'ios');
        $refreshTokens->createForUser($other, 'ios');
        $user->createToken('test');
        $other->createToken('test');

        $this->postWebhook(['sub' => 'revoked-sub'])->assertNoContent();

        $this->assertDatabaseMissing('refresh_tokens', ['user_id' => $user->id]);
        $this->assertSame(0, $user->tokens()->count());

        // Only the revoked user is affected.
        $this->assertDatabaseHas('refresh_tokens', ['user_id' => $other->id]);
        $this->assertSame(1, $other->tokens()->count());
    }

    public function test_revoked_refresh_token_can_no_longer_mint_an_access_token(): void
    {
        $user = $this->makeUser(['avarewase_sub' => 'revoked-sub']);
        $plain = app(RefreshTokenService::class)->createForUser($user);

        $this->postWebhook(['sub' => 'revoked-sub'])->assertNoContent();

        $this->postJson('/api/auth/refresh', ['refresh_token' => $plain])->assertStatus(401);
    }

    public function test_webhook_with_an_invalid_signature_changes_nothing(): void
    {
        $user = $this->makeUser(['avarewase_sub' => 'revoked-sub']);
        app(RefreshTokenService::class)->createForUser($user);

        $this->postWebhook(['sub' => 'revoked-sub'], 'sha256=forged')->assertStatus(401);

        $this->assertDatabaseHas('refresh_tokens', ['user_id' => $user->id]);
    }

    // ---------------------------------------------------------------
    // Gap fixes: callback errors, logout, QR bypass, config check
    // ---------------------------------------------------------------

    public function test_callback_where_the_user_cancelled_redirects_to_login(): void
    {
        $this->mock(AvarewaseClient::class, fn (MockInterface $mock) => $mock->shouldNotReceive('exchangeCodeForTokens'));

        $this->withSession(['avarewase_sso.state' => 'the-state', 'avarewase_sso.code_verifier' => 'the-verifier'])
            ->get(route('avarewase.callback', ['error' => 'access_denied', 'state' => 'the-state']))
            ->assertRedirect(route('loginPage'))
            ->assertSessionHasErrors(['membership_code' => __('messages.sso_login_cancelled')])
            ->assertSessionMissing('avarewase_sso.state');

        $this->assertGuest();
    }

    public function test_callback_with_another_sso_error_redirects_to_login(): void
    {
        $this->mock(AvarewaseClient::class, fn (MockInterface $mock) => $mock->shouldNotReceive('exchangeCodeForTokens'));

        $this->get(route('avarewase.callback', ['error' => 'server_error', 'state' => 'x']))
            ->assertRedirect(route('loginPage'))
            ->assertSessionHasErrors(['membership_code' => __('auth.failed')]);
    }

    public function test_callback_with_neither_code_nor_error_redirects_to_login(): void
    {
        $this->get(route('avarewase.callback', ['state' => 'x']))
            ->assertRedirect(route('loginPage'))
            ->assertSessionHasErrors('code');
    }

    public function test_logout_makes_the_next_sso_login_prompt_for_credentials(): void
    {
        $this->actingAs($this->makeAdmin())->post(route('logout'))->assertRedirect(route('loginPage'));
        $this->assertGuest();

        $first = $this->get(route('avarewase.login'))->headers->get('Location');
        parse_str((string) parse_url($first, PHP_URL_QUERY), $query);
        $this->assertSame('login', $query['prompt'] ?? null);

        // Only the first login after a logout is forced.
        $second = $this->get(route('avarewase.login'))->headers->get('Location');
        parse_str((string) parse_url($second, PHP_URL_QUERY), $query);
        $this->assertArrayNotHasKey('prompt', $query);
    }

    public function test_web_qr_login_is_unavailable_in_production(): void
    {
        $this->app['env'] = 'production';

        // CSRF checks re-engage outside the testing env; skip them to reach the controller.
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('login.qr'), ['qr_code' => 'anything'])->assertNotFound();
    }

    public function test_mobile_qr_login_is_refused_for_an_sso_linked_account(): void
    {
        $user = $this->makeUser(['avarewase_sub' => 'linked-sub']);
        $this->mock(QrCodeCredentialsService::class, fn (MockInterface $mock) => $mock->shouldReceive('decode')
            ->andReturn(['membership_code' => $user->membership_code, 'name' => 'Someone', 'groups' => []]));

        $this->postJson('/api/auth/login', ['qr_code' => 'scanned'])
            ->assertStatus(403)
            ->assertJsonMissingPath('data.token');

        $this->assertDatabaseMissing('refresh_tokens', ['user_id' => $user->id]);
    }

    public function test_check_config_flags_a_missing_webhook_secret_and_non_database_sessions(): void
    {
        config(['avarewase-sso.logout_webhook.secret' => null, 'session.driver' => 'file']);
        $this->artisan('sso:check-config')->assertFailed();

        config(['avarewase-sso.logout_webhook.secret' => 'secret', 'session.driver' => 'database']);
        $this->artisan('sso:check-config')->assertSuccessful();
    }
}
