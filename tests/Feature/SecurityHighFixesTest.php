<?php

namespace Tests\Feature;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Exceptions\SsoProvisioningException;
use App\Http\Middleware\TrustHosts;
use App\Models\Group;
use App\Models\User;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityHighFixesTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'avarewase-sso.logout_webhook.secret' => self::SECRET,
            'avarewase-sso.client_id' => 'rashi-web',
        ]);

        Group::create(['name' => 'General', 'abbreviation' => 'GN']);
        foreach (['user', 'admin', 'reward_agent'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);

        parent::tearDown();
    }

    private function revoke(User $user): void
    {
        $body = json_encode([
            'event' => 'user.access_revoked',
            'client_id' => 'rashi-web',
            'sub' => $user->avarewase_sub,
            'revoked_at' => now()->toIso8601String(),
            'nonce' => Str::random(32),
        ]);

        $this->call('POST', '/login/avarewase/logout-webhook', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SSO_SIGNATURE' => 'sha256='.hash_hmac('sha256', $body, self::SECRET),
        ], content: $body)->assertNoContent();

        // The next request must read the member from the session again.
        $this->app['auth']->forgetGuards();
    }

    /** A member session as it is found on a later request: ids only, no user in memory. */
    private function memberSession(User $user): void
    {
        $this->withSession([Auth::guard('member')->getName() => $user->id]);
    }

    private function member(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['avarewase_sub' => 'member-sub'])->save();

        return $user;
    }

    public function test_revocation_signs_the_member_out_of_the_card_page(): void
    {
        $user = $this->member();
        $this->memberSession($user);
        $this->get('/me/card')->assertOk();

        $this->revoke($user);

        $this->get('/me/card')->assertRedirect(route('member.login'));
        $this->assertGuest('member');
    }

    public function test_a_revoked_session_the_web_app_never_saw_gets_no_token(): void
    {
        $user = $this->member();
        $this->memberSession($user);
        $this->get('/me/card')->assertOk();

        $this->revoke($user);

        $this->get('/app')->assertOk()->assertViewHas('signedIn', false);
        $this->app['auth']->forgetGuards();
        $this->postJson('/me/app/token')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_signing_in_again_after_a_revocation_works(): void
    {
        $user = $this->member();
        $this->revoke($user);

        $this->startSession();
        $request = Request::create('/me/card');
        $request->setLaravelSession($this->app['session.store']);
        $this->app->instance('request', $request);
        Auth::guard('member')->login($user->fresh());

        $this->withSession($this->app['session.store']->all());
        $this->app['auth']->forgetGuards();
        $this->get('/me/card')->assertOk();
    }

    public function test_membership_code_does_not_claim_a_staff_account(): void
    {
        $provisioner = app(RashiAvarewaseUserProvisioner::class);

        foreach (User::PANEL_ROLES as $i => $role) {
            $staff = User::factory()->create(['membership_code' => "STAFF{$i}"]);
            $staff->assignRole($role);
            $info = $this->info(['sub' => "intruder-{$i}", 'membership_code' => "STAFF{$i}"]);

            $this->assertNull($provisioner->findLocalUser($info));
            $this->assertThrows(fn () => $provisioner->resolve($info), SsoProvisioningException::class);
            $this->assertNull($staff->fresh()->avarewase_sub);
        }
    }

    public function test_membership_code_still_claims_an_ordinary_member(): void
    {
        $user = User::factory()->create(['membership_code' => 'MEMBER1']);

        $this->assertTrue($user->is(app(RashiAvarewaseUserProvisioner::class)
            ->findLocalUser($this->info(['sub' => 'new-sub', 'membership_code' => 'MEMBER1']))));
    }

    public function test_an_operator_can_link_a_staff_account(): void
    {
        $staff = User::factory()->create(['membership_code' => 'STAFF9']);
        $staff->assignRole('admin');

        $this->artisan('sso:link', ['membership_code' => 'STAFF9', 'sub' => 'staff-sub'])->assertSuccessful();
        $this->assertSame('staff-sub', $staff->fresh()->avarewase_sub);

        // Never moves a link, and never gives one identity to two accounts.
        $this->artisan('sso:link', ['membership_code' => 'STAFF9', 'sub' => 'other-sub'])->assertFailed();
        User::factory()->create(['membership_code' => 'STAFF10']);
        $this->artisan('sso:link', ['membership_code' => 'STAFF10', 'sub' => 'staff-sub'])->assertFailed();
    }

    public function test_requests_for_another_host_are_refused(): void
    {
        config(['app.url' => 'https://rashi.example.com']);
        // The framework skips the check in tests, so switch it on.
        $this->app->bind(TrustHosts::class, fn (Application $app) => new class($app) extends TrustHosts
        {
            protected function shouldSpecifyTrustedHosts()
            {
                return true;
            }
        });

        $this->get('http://attacker.test/me/login')->assertBadRequest();
        $this->get('https://rashi.example.com/me/login')->assertOk();
    }

    private function info(array $claims): AvarewaseUserInfo
    {
        return AvarewaseUserInfo::fromResponse($claims + ['name' => 'Someone']);
    }
}
