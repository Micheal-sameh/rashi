<?php

namespace Tests\Feature;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Enums\BonusPenaltyType;
use App\Models\BonusPenalty;
use App\Models\User;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class WelcomeBonusTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    public function test_a_new_member_gets_fifty_points_once(): void
    {
        $admin = $this->makeAdmin();
        $info = $this->info('NEW0001');

        $user = app(RashiAvarewaseUserProvisioner::class)->resolve($info);
        $again = app(RashiAvarewaseUserProvisioner::class)->resolve($info);

        $this->assertSame(50, (int) $user->points);
        $this->assertSame(50, (int) $again->points);
        $bonus = BonusPenalty::sole();
        $this->assertSame(BonusPenaltyType::WELCOME_BONUS, (int) $bonus->type);
        $this->assertSame($admin->id, (int) $bonus->created_by);
        $this->assertDatabaseHas('point_histories', ['user_id' => $user->id, 'amount' => 50]);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $user->id]);
        $this->assertStringContainsString('bg-success-subtle', view('bonus-penalties._type_badge', ['bonusPenalty' => $bonus])->render());
    }

    public function test_an_existing_account_gets_nothing(): void
    {
        $this->seedRoles();
        User::factory()->create(['membership_code' => 'OLD0001', 'points' => 7]);

        $user = app(RashiAvarewaseUserProvisioner::class)->resolve($this->info('OLD0001'));

        $this->assertSame(7, (int) $user->points);
        $this->assertSame(0, BonusPenalty::count());
    }

    private function info(string $code): AvarewaseUserInfo
    {
        return AvarewaseUserInfo::fromResponse([
            'sub' => 'sub-'.$code,
            'name' => 'New Member',
            'membership_code' => $code,
        ]);
    }
}
