<?php

namespace Tests\Feature;

use App\Enums\BonusPenaltyStatus;
use App\Models\BonusPenalty;
use App\Models\User;
use App\Services\BonusPenaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BonusPenaltyApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function service(): BonusPenaltyService
    {
        return app(BonusPenaltyService::class);
    }

    private function loginAdmin(): User
    {
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Auth::login($admin);

        return $admin;
    }

    public function test_approving_pending_bonus_credits_points_once(): void
    {
        $this->loginAdmin();
        $user = User::factory()->create(['points' => 100]);
        $bonus = BonusPenalty::factory()->create([
            'user_id' => $user->id,
            'points' => 10,
            'status' => BonusPenaltyStatus::PENDING_APPROVAL,
        ]);

        $this->service()->approve($bonus);

        $this->assertSame(110, $user->fresh()->points);
        $this->assertSame(BonusPenaltyStatus::APPLIED, $bonus->fresh()->status);
    }

    public function test_approving_pending_penalty_debits_points_once(): void
    {
        $this->loginAdmin();
        $user = User::factory()->create(['points' => 100]);
        $penalty = BonusPenalty::factory()->penalty()->create([
            'user_id' => $user->id,
            'points' => 30,
            'status' => BonusPenaltyStatus::PENDING_APPROVAL,
        ]);

        $this->service()->approve($penalty);

        $this->assertSame(70, $user->fresh()->points);
    }

    public function test_second_approval_does_not_change_points(): void
    {
        $this->loginAdmin();
        $user = User::factory()->create(['points' => 100]);
        $bonus = BonusPenalty::factory()->create([
            'user_id' => $user->id,
            'points' => 10,
            'status' => BonusPenaltyStatus::PENDING_APPROVAL,
        ]);
        $stale = BonusPenalty::find($bonus->id);

        $this->service()->approve($bonus);

        try {
            $this->service()->approve($stale);
            $this->fail('Second approval should have been rejected.');
        } catch (\DomainException $e) {
            $this->assertSame(110, $user->fresh()->points);
        }
    }

    public function test_rejecting_applied_record_changes_nothing(): void
    {
        $this->loginAdmin();
        $user = User::factory()->create(['points' => 100]);
        $bonus = BonusPenalty::factory()->create([
            'user_id' => $user->id,
            'points' => 10,
            'status' => BonusPenaltyStatus::PENDING_APPROVAL,
        ]);
        $this->service()->approve($bonus);

        try {
            $this->service()->reject(BonusPenalty::find($bonus->id));
            $this->fail('Rejecting an approved record should fail.');
        } catch (\DomainException $e) {
            $this->assertSame(110, $user->fresh()->points);
            $this->assertDatabaseHas('bonuses_penalties', [
                'id' => $bonus->id,
                'status' => BonusPenaltyStatus::APPLIED,
            ]);
        }
    }
}
