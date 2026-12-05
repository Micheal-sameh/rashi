<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Models\BonusPenalty;
use App\Models\PointHistory;
use App\Models\Quiz;
use App\Models\User;
use App\Services\PointTransferService;
use App\Services\UserHistoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RefactorRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_point_transfer_admin_routes_reject_non_admins(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('point-transfers.index'))->assertForbidden();
        $this->actingAs($user)->post(route('point-transfers.store'), [])->assertForbidden();
        $this->actingAs($user)->postJson(route('point-transfers.maxTransferable'), [])->assertForbidden();
    }

    public function test_point_transfer_admin_routes_allow_admins(): void
    {
        $this->actingAs($this->admin())->get(route('point-transfers.index'))->assertOk();
    }

    public function test_transfer_rule_violations_throw_business_rule_exception(): void
    {
        $user = User::factory()->inFamily(7, 1)->create(['points' => 500]);
        $this->actingAs($user);

        $this->expectException(BusinessRuleException::class);

        app(PointTransferService::class)->transferPoints([
            'sender_id' => $user->id,
            'receiver_id' => $user->id,
            'points' => 10,
        ]);
    }

    public function test_user_history_totals_split_credit_and_debit(): void
    {
        $user = User::factory()->create();

        foreach ([[Quiz::class, 40], [BonusPenalty::class, 10], ['App\\Models\\Order', 25]] as [$type, $amount]) {
            PointHistory::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'points' => 0,
                'score' => 0,
                'subject_id' => 1,
                'subject_type' => $type,
            ]);
        }

        $result = app(UserHistoryService::class)->search($user->name);

        $this->assertSame(50.0, (float) $result['totalCredit']);
        $this->assertSame(25.0, (float) $result['totalDebit']);
        $this->assertCount(3, $result['pointHistory']);
    }

    public function test_user_history_search_without_query_is_empty(): void
    {
        $result = app(UserHistoryService::class)->search(null);

        $this->assertNull($result['user']);
        $this->assertCount(0, $result['pointHistory']);
    }
}
