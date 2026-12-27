<?php

namespace Tests\Feature;

use App\Enums\BonusPenaltyStatus;
use App\Enums\OrderStatus;
use App\Events\BonusPenaltyCreated;
use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Jobs\SendPointTransferNotification;
use App\Models\BonusPenalty;
use App\Models\Order;
use App\Models\PointHistory;
use App\Models\PointTransfer;
use App\Models\Quiz;
use App\Models\Reward;
use App\Models\User;
use App\Services\BonusPenaltyService;
use App\Services\PointTransferLimitCalculator;
use App\Services\UserHistoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class PointsEconomyFixesTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([OrderCreated::class, OrderCancelled::class, BonusPenaltyCreated::class]);
        Bus::fake([SendPointTransferNotification::class]);
    }

    private function history(User $user, string $type, int $subjectId, int $amount): PointHistory
    {
        return PointHistory::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'points' => 0,
            'score' => 0,
            'subject_id' => $subjectId,
            'subject_type' => $type,
        ]);
    }

    public function test_penalties_are_debit_and_received_transfers_are_credit(): void
    {
        $user = User::factory()->create(['name' => 'Zed History Totals']);
        $penalty = BonusPenalty::factory()->penalty()->create(['user_id' => $user->id]);
        $received = PointTransfer::factory()->create(['receiver_id' => $user->id]);
        $sent = PointTransfer::factory()->create(['sender_id' => $user->id]);

        $this->history($user, BonusPenalty::class, $penalty->id, 30);
        $this->history($user, PointTransfer::class, $received->id, 20);
        $this->history($user, PointTransfer::class, $sent->id, 7);

        $result = app(UserHistoryService::class)->search($user->name);

        $this->assertSame(20.0, (float) $result['totalCredit']);
        $this->assertSame(37.0, (float) $result['totalDebit']);
    }

    public function test_demoted_admin_creates_a_pending_bonus_at_once(): void
    {
        $admin = $this->makeAdmin();
        $target = $this->makeUser();
        $data = ['user_id' => $target->id, 'type' => 1, 'points' => 5, 'reason' => 'x'];
        $this->actingAs($admin);

        $this->assertSame(BonusPenaltyStatus::APPLIED, app(BonusPenaltyService::class)->store($data)->status);

        $admin->syncRoles(['user']);

        $this->assertSame(BonusPenaltyStatus::PENDING_APPROVAL, app(BonusPenaltyService::class)->store($data)->status);
    }

    public function test_last_month_is_the_previous_month_on_a_31st(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 31));
        $user = User::factory()->create();
        $this->history($user, Quiz::class, 1, 1000)
            ->forceFill(['created_at' => now()->setDate(2026, 2, 10)])->save();

        $this->assertSame(1000, app(PointTransferLimitCalculator::class)->getPointsGainedLastMonth($user->id));
    }

    public function test_cancelled_orders_leave_my_orders_total(): void
    {
        $reward = Reward::factory()->create(['points' => 100, 'quantity' => 5]);
        $user = $this->makeUser();
        $user->forceFill(['points' => 500])->save();
        Sanctum::actingAs($user);
        $payload = ['reward_id' => $reward->id, 'quantity' => 1];

        $this->postJson('/api/orders', $payload)->assertOk();
        $this->assertSame(400, $user->fresh()->points);

        Order::query()->update(['status' => OrderStatus::CANCELLED]);

        $this->getJson('/api/orders/my-orders')->assertOk()->assertJsonPath('additional_data.total_points', 0);
    }

    public function test_transfer_show_returns_only_summaries_of_the_parties(): void
    {
        $sender = $this->makeUser();
        $transfer = PointTransfer::factory()->create(['sender_id' => $sender->id]);
        Sanctum::actingAs($sender);

        $this->getJson("/api/point-transfers/{$transfer->id}")
            ->assertOk()
            ->assertJsonPath('data.sender.id', $sender->id)
            ->assertJsonMissingPath('data.receiver.email')
            ->assertJsonMissingPath('data.receiver.points')
            ->assertJsonMissingPath('data.creator.email');
    }

    public function test_unknown_order_and_reward_ids_return_404(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->putJson('/admin/orders/received/999999')->assertStatus(404);
        $this->putJson('/admin/orders/cancel/999999')->assertStatus(404);
        $this->putJson('/admin/rewards/999999/cancel')->assertStatus(404);
        $this->putJson('/admin/rewards/999999/activate')->assertStatus(404);
    }
}
