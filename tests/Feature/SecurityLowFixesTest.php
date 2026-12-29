<?php

namespace Tests\Feature;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Enums\CompetitionStatus;
use App\Enums\RewardStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Auth\RashiAvarewaseLogoutWebhookController;
use App\Jobs\ProcessCompetitionLeaderboardExport;
use App\Models\AppleWalletRegistration;
use App\Models\AuditLog;
use App\Models\Competition;
use App\Models\Group;
use App\Models\Quiz;
use App\Models\Reward;
use App\Models\User;
use App\Rules\CanSolveQuizRule;
use App\Services\AppleWalletService;
use App\Services\OrderService;
use App\Services\RefreshTokenService;
use App\Services\SettingService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;
use ReflectionMethod;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityLowFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Group::create(['name' => 'General', 'abbreviation' => 'GN']);
        foreach (['user', 'admin', 'reward_agent'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    private function fcm(User $user, string $token): void
    {
        $user->fcmTokens()->create(['token' => $token, 'imei' => $token, 'device_type' => 'android']);
    }

    public function test_a_server_error_on_refresh_is_not_described_to_the_caller(): void
    {
        config(['app.debug' => false]);
        $this->mock(RefreshTokenService::class, fn ($mock) => $mock
            ->shouldReceive('rotateByPlain')->andThrow(new RuntimeException('SQLSTATE host=10.0.0.5')));

        $response = $this->postJson('/api/auth/refresh', ['refresh_token' => str_repeat('a', 64)]);

        $response->assertStatus(500);
        $this->assertStringNotContainsString('10.0.0.5', (string) json_encode($response->json('message')));
    }

    public function test_an_expired_replayed_refresh_token_still_ends_its_chain(): void
    {
        $user = User::factory()->create();
        $service = app(RefreshTokenService::class);
        $old = $service->createForUser($user, 'android', 'device');
        $next = $service->rotateByPlain($old)[0];
        $this->fcm($user, 'device');
        $this->fcm($user, 'other-device');
        $user->refreshTokens()->whereNotNull('revoked_at')->update(['expires_at' => now()->subDay()]);

        foreach ([$old, $next] as $plain) {
            $this->assertThrows(fn () => $service->rotateByPlain($plain), RuntimeException::class);
        }
        // Only the replayed device: the others never register again without a new sign-in.
        $this->assertSame(['other-device'], $user->fcmTokens()->pluck('token')->all());
    }

    public function test_deleting_all_tokens_removes_push_registrations(): void
    {
        $this->fcm(User::factory()->create(), 'device');

        app(SettingService::class)->deleteAllTokens();

        $this->assertDatabaseCount('fcm_tokens', 0);
    }

    public function test_a_member_keeps_only_a_few_push_registrations(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (range(1, 14) as $i) {
            $this->postJson('/api/fcm-tokens', ['token' => "token-{$i}", 'imei' => "imei-{$i}", 'device_type' => 'android'])
                ->assertSuccessful();
        }

        $this->assertSame(10, $user->fcmTokens()->count());
        $this->assertTrue($user->fcmTokens()->where('token', 'token-14')->exists());
    }

    public function test_a_pass_keeps_only_a_few_device_registrations(): void
    {
        config(['wallet.apple.pass_type_identifier' => 'pass.test']);
        $user = User::factory()->create();
        $serial = app(AppleWalletService::class)->serialNumber($user);
        $token = app(AppleWalletService::class)->authenticationToken($serial);

        foreach (range(1, 14) as $i) {
            $this->postJson("/api/wallet/apple-service/v1/devices/device-{$i}/registrations/pass.test/{$serial}",
                ['pushToken' => 'push'], ['Authorization' => "ApplePass {$token}"])->assertSuccessful();
        }

        $this->assertSame(10, AppleWalletRegistration::where('user_id', $user->id)->count());
    }

    public function test_the_audit_log_does_not_hold_card_secrets(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['card_pin' => 'hashed-pin', 'card_code' => 'secret-code'])->save();

        $logged = (string) AuditLog::query()->get()->toJson();

        $this->assertStringNotContainsString('hashed-pin', $logged);
        $this->assertStringNotContainsString('secret-code', $logged);
    }

    public function test_the_sign_in_and_reset_forms_do_not_say_which_accounts_exist(): void
    {
        User::factory()->create(['membership_code' => 'REAL1', 'email' => 'real@example.com']);

        foreach (['REAL1', 'NOBODY'] as $code) {
            $this->post('/admin/auth/login', ['membership_code' => $code, 'password' => 'wrong'])
                ->assertSessionHasErrors(['membership_code' => __('auth.failed')]);
        }

        foreach (['real@example.com', 'nobody@example.com'] as $email) {
            $this->post('/admin/auth/reset-password', [
                'token' => 'x', 'email' => $email,
                'password' => 'A-long-passw0rd!', 'password_confirmation' => 'A-long-passw0rd!',
            ])->assertSessionHasErrors(['email' => 'The password reset link is invalid or has expired.']);
        }
    }

    public function test_a_future_quiz_cannot_be_solved(): void
    {
        $quiz = Quiz::factory()->create(['date' => today()]);
        $quiz->competition->forceFill(['status' => CompetitionStatus::ACTIVE])->save();
        $this->actingAs(User::factory()->create());
        $allowed = fn () => Validator::make(['quiz_id' => $quiz->id], ['quiz_id' => [new CanSolveQuizRule]])->passes();

        $this->assertTrue($allowed());

        $quiz->forceFill(['date' => today()->addDay()])->save();
        $this->assertFalse($allowed());
    }

    public function test_a_boolean_reward_id_orders_nothing(): void
    {
        Reward::factory()->create(['status' => RewardStatus::ACTIVE, 'quantity' => 5, 'points' => 1]);
        $user = User::factory()->create();
        $user->forceFill(['points' => 100])->save();
        Sanctum::actingAs($user);

        $this->postJson('/api/orders', ['reward_id' => true, 'quantity' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('reward_id');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_an_error_page_does_not_link_to_another_site(): void
    {
        $this->app['request']->headers->set('referer', 'https://attacker.test/x');

        $html = view('errors._message', ['icon' => 'x', 'code' => 429, 'heading' => 'h', 'description' => 'd'])->render();

        $this->assertStringNotContainsString('attacker.test', $html);
    }

    public function test_an_unfinished_sign_in_after_logout_still_asks_for_credentials(): void
    {
        $this->withSession(['avarewase_sso.force_login' => true]);

        $this->get('/me/login/sso')->assertRedirectContains('prompt=login');
        $this->get('/me/login/sso')->assertRedirectContains('prompt=login');
    }

    public function test_only_posting_the_leaderboard_export_sends_the_email(): void
    {
        Queue::fake();
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $competition = Competition::factory()->create();
        $url = "/admin/competitions/{$competition->id}/leaderboard/export";

        $this->actingAs($admin, 'web')->get($url)->assertOk();
        Queue::assertNothingPushed();

        $this->post($url)->assertOk();
        Queue::assertPushed(ProcessCompetitionLeaderboardExport::class);
    }

    public function test_card_secrets_already_logged_are_removed(): void
    {
        $log = AuditLog::create([
            'action' => 'updated', 'model_type' => User::class, 'model_id' => 1, 'user_name' => 'System',
            'old_values' => ['card_pin' => 'old-hash', 'name' => 'Kept'],
            'new_values' => ['card_code' => 'old-code'],
        ]);

        (require database_path('migrations/2026_12_29_000000_redact_card_secrets_in_audit_logs.php'))->up();

        $this->assertSame(['card_pin' => '***REDACTED***', 'name' => 'Kept'], $log->fresh()->old_values);
        $this->assertSame(['card_code' => '***REDACTED***'], $log->fresh()->new_values);
    }

    public function test_an_sso_picture_is_not_followed_to_another_address(): void
    {
        Http::fake(['*' => Http::response('', 302, ['Location' => 'https://attacker.test/x.png'])]);
        config(['avarewase-sso.base_url' => 'https://auth.example.com']);
        $user = User::factory()->create();
        $provisioner = app(RashiAvarewaseUserProvisioner::class);

        (new ReflectionMethod($provisioner, 'syncAvatarFromSso'))->invoke($provisioner, $user, 'https://auth.example.com/a.png');

        $this->assertCount(0, $user->getMedia('profile_images'));
        Http::assertSentCount(1);
    }

    public function test_an_sso_picture_is_still_saved(): void
    {
        Storage::fake(config('media-library.disk_name'));
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Http::fake(['*' => Http::response($png)]);
        config(['avarewase-sso.base_url' => 'https://auth.example.com']);
        $user = User::factory()->create();
        $provisioner = app(RashiAvarewaseUserProvisioner::class);

        (new ReflectionMethod($provisioner, 'syncAvatarFromSso'))->invoke($provisioner, $user, 'https://auth.example.com/a.png');

        $this->assertSame('avatar.png', $user->fresh()->getFirstMedia('profile_images')?->file_name);
    }

    public function test_logging_out_of_the_web_app_destroys_the_session_and_forces_a_new_sign_in(): void
    {
        foreach (['/me/app/logout', '/me/logout'] as $url) {
            $this->actingAs(User::factory()->create(), 'member');
            $this->get('/app')->assertOk();
            $old = session()->getId();
            session()->save();

            $this->withCookie(session()->getName(), $old)->post($url)->assertSessionHas('avarewase_sso.force_login', true);

            $this->assertSame('', (string) session()->getHandler()->read($old), $url);
        }
    }

    public function test_another_spelling_of_a_code_shares_its_login_limit(): void
    {
        foreach (['REAL1', 'NOBODY1'] as $code) {
            User::factory()->create(['membership_code' => 'X'.$code]);
            foreach (range(1, 5) as $i) {
                $this->post('/admin/auth/login', ['membership_code' => $code, 'password' => 'wrong'])->assertRedirect();
            }
            $this->post('/admin/auth/login', ['membership_code' => "\u{FF4E}".substr($code, 1), 'password' => 'wrong']);
            $this->post('/admin/auth/login', ['membership_code' => substr($code, 0, 2)."\u{200B}".substr($code, 2), 'password' => 'wrong'])
                ->assertStatus(429);
        }
    }

    public function test_the_reset_email_is_still_sent(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'real@example.com']);

        $this->post('/admin/auth/forgot-password', ['email' => 'real@example.com'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_deleting_all_tokens_cannot_be_repeated_quickly(): void
    {
        $route = app('router')->getRoutes()->getByName('settings.deleteAllTokens');

        $this->assertContains('throttle:5,1', $route->gatherMiddleware());
    }

    public function test_an_oversized_answer_list_is_refused_without_checking_each_item(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/user-answers', ['quiz_id' => 1, 'questions' => array_fill(0, 201, ['question_id' => 1, 'answer_id' => 1])])
            ->assertStatus(422)->assertJsonValidationErrors('questions')->assertJsonMissingValidationErrors('questions.0.question_id');
    }

    public function test_leaving_a_group_hides_its_competitions_at_once(): void
    {
        $group = Group::factory()->create();
        $competition = Competition::factory()->create(['name' => 'Group Cup']);
        $competition->groups()->attach($group);
        $user = User::factory()->create();
        $user->groups()->attach($group);
        $token = $user->createToken('t')->plainTextToken;
        $names = fn () => (string) $this->withToken($token)->getJson('/api/competitions')->assertOk()->getContent();

        $this->assertStringContainsString('Group Cup', $names());
        $user->groups()->detach($group);
        $user->groups()->attach(Group::factory()->create());

        $this->assertStringNotContainsString('Group Cup', $names());
    }

    public function test_an_order_is_refused_if_the_reward_went_off_sale_after_validation(): void
    {
        $reward = Reward::factory()->create(['status' => RewardStatus::INACTIVE, 'quantity' => 5, 'points' => 1]);
        $user = User::factory()->create();
        $user->forceFill(['points' => 100])->save();
        $this->actingAs($user);

        $this->assertThrows(fn () => app(OrderService::class)->store($reward->id, 1), BusinessRuleException::class);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_replaying_a_token_without_a_family_ends_every_login(): void
    {
        $user = User::factory()->create();
        $service = app(RefreshTokenService::class);
        $old = $service->createForUser($user);
        $service->createForUser($user);
        $service->findByPlain($old)->forceFill(['family_id' => null, 'revoked_at' => now()])->save();

        $this->assertThrows(fn () => $service->rotateByPlain($old), RuntimeException::class);

        $this->assertSame(0, $user->refreshTokens()->count());
    }

    public function test_sso_revocation_removes_push_registrations(): void
    {
        $user = User::factory()->create();
        $this->fcm($user, 'device');

        (new ReflectionMethod(RashiAvarewaseLogoutWebhookController::class, 'revokeSanctumTokens'))
            ->invoke(app(RashiAvarewaseLogoutWebhookController::class), $user);

        $this->assertSame(0, $user->fcmTokens()->count());
    }
}
