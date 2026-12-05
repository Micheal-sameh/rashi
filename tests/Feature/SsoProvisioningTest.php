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
}
