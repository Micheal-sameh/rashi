<?php

namespace Tests\Feature;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Http\Resources\UserResource;
use App\Models\User;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SsoProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'user', 'guard_name' => 'web']);
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
    }

    protected function info(array $overrides = []): AvarewaseUserInfo
    {
        return AvarewaseUserInfo::fromResponse($overrides + [
            'sub' => 'sub-'.uniqid(),
            'name' => 'Sso Person',
            'email' => 'sso-'.uniqid().'@example.com',
            'email_verified' => true,
            'membership_code' => 'E9C9F9NR'.random_int(1000, 9999),
        ]);
    }

    public function test_avatar_urls_are_limited_to_the_sso_host_over_https(): void
    {
        config(['avarewase-sso.base_url' => 'https://auth.example.test']);

        $provisioner = new class extends RashiAvarewaseUserProvisioner
        {
            public function trusted(string $url): bool
            {
                return $this->isTrustedPictureUrl($url);
            }
        };

        $this->assertTrue($provisioner->trusted('https://auth.example.test/a.png'));
        $this->assertTrue($provisioner->trusted('https://cdn.auth.example.test/a.png'));

        $this->assertFalse($provisioner->trusted('http://auth.example.test/a.png'));
        $this->assertFalse($provisioner->trusted('https://evil.test/a.png'));
        $this->assertFalse($provisioner->trusted('https://auth.example.test.evil.test/a.png'));
        $this->assertFalse($provisioner->trusted('https://notauth.example.test/a.png'));
        $this->assertFalse($provisioner->trusted('https://auth.example.test@evil.test/a.png'));
        $this->assertFalse($provisioner->trusted('https://127.0.0.1/a.png'));
        $this->assertFalse($provisioner->trusted('https://auth.example.test:8443/a.png'));
    }

    public function test_google_drive_oauth_callback_is_not_public(): void
    {
        $this->get('/oauth2callback?code=abc')->assertRedirect();
    }

    public function test_new_sso_user_gets_user_role(): void
    {
        $user = app(RashiAvarewaseUserProvisioner::class)->resolve($this->info());

        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_user_resource_handles_user_without_roles(): void
    {
        $user = User::factory()->create()->load('roles');

        $array = (new UserResource($user))->toArray(Request::create('/'));

        $this->assertNull($array['role']);
    }

    public function test_email_collision_does_not_throw(): void
    {
        $other = User::factory()->create(['email' => 'taken@example.com']);

        $user = app(RashiAvarewaseUserProvisioner::class)
            ->resolve($this->info(['email' => 'taken@example.com']));

        $this->assertNotSame($other->id, $user->id);
        $this->assertNotSame('taken@example.com', $user->fresh()->email);
    }

    public function test_verified_email_does_not_link_admin_account(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->assignRole('admin');

        $this->assertNull(app(RashiAvarewaseUserProvisioner::class)
            ->findLocalUser($this->info(['email' => 'admin@example.com', 'membership_code' => null])));
    }

    public function test_services_follow_the_sso(): void
    {
        $provisioner = app(RashiAvarewaseUserProvisioner::class);
        $sub = 'sub-services';
        $code = 'E9C9F9NR1';
        $login = fn (array $claims) => $provisioner->resolve($this->info($claims + ['sub' => $sub, 'membership_code' => $code]));
        $service = ['id' => 7, 'name' => 'Primary', 'abbreviation' => 'PRI', 'role' => 'student'];
        $roles = fn (User $user) => $user->services()->get()->mapWithKeys(fn ($s) => [$s->name => $s->pivot->role])->all();

        $user = $login(['services' => [$service, ['id' => 8, 'name' => 'Odd', 'role' => 'owner']]]);
        $this->assertSame(['Primary' => 'student'], $roles($user), 'an unknown role is skipped');
        $this->assertFalse($user->hasRole('admin'));

        // Renamed in the SSO and the member now serves in it: still one service.
        $login(['services' => [['name' => 'Primary Boys', 'role' => 'servant'] + $service]]);
        $this->assertSame(['Primary Boys' => 'servant'], $roles($user));
        $this->assertDatabaseCount('services', 1);
        $this->assertFalse($user->fresh()->hasRole('admin'), 'serving grants nothing in rashi');

        $login([]);
        $this->assertSame(['Primary Boys' => 'servant'], $roles($user), 'no claim changes nothing');

        $login(['services' => []]);
        $this->assertSame([], $roles($user));
    }
}
