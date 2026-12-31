<?php

namespace Tests\Feature;

use App\Jobs\SendPointTransferNotification;
use App\Models\PointHistory;
use App\Models\Quiz;
use App\Models\User;
use App\Services\PointTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class PointTransferServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): PointTransferService
    {
        return app(PointTransferService::class);
    }

    /**
     * Sender needs points gained last month (30% of it is the monthly transfer cap).
     */
    private function giveLastMonthGains(User $user, int $amount): void
    {
        $history = PointHistory::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'points' => $amount,
            'score' => $amount,
            'subject_id' => 1,
            'subject_type' => Quiz::class,
        ]);
        $history->forceFill(['created_at' => now()->subMonthNoOverflow()->startOfMonth()->addDay()])->save();
    }

    public function test_successful_transfer_moves_points_and_charges_ten_percent_fee(): void
    {
        Bus::fake([SendPointTransferNotification::class]);

        $sender = User::factory()->inFamily(7, 1)->create(['points' => 500]);
        $this->actingAs($sender);
        $receiver = User::factory()->inFamily(7, 2)->create(['points' => 50]);
        $this->giveLastMonthGains($sender, 1000);

        $transfer = $this->service()->transferPoints([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'points' => 100,
            'reason' => 'gift',
        ]);

        $this->assertSame(100, $transfer->points);
        $this->assertSame('E1C1F7', $transfer->family_code);
        // 100 transferred + 10 fee
        $this->assertSame(390, $sender->fresh()->points);
        $this->assertSame(150, $receiver->fresh()->points);
        Bus::assertDispatched(SendPointTransferNotification::class);
    }

    public function test_transfer_fails_when_sender_has_insufficient_points(): void
    {
        Bus::fake([SendPointTransferNotification::class]);

        $sender = User::factory()->inFamily(7, 1)->create(['points' => 105]);
        $receiver = User::factory()->inFamily(7, 2)->create(['points' => 0]);
        $this->giveLastMonthGains($sender, 1000);

        try {
            // needs 100 + 10 fee = 110 > 105
            $this->service()->transferPoints([
                'sender_id' => $sender->id,
                'receiver_id' => $receiver->id,
                'points' => 100,
            ]);
            $this->fail('Expected an exception for insufficient points.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('enough points', $e->getMessage());
        }

        $this->assertSame(105, $sender->fresh()->points);
        $this->assertSame(0, $receiver->fresh()->points);
        Bus::assertNotDispatched(SendPointTransferNotification::class);
    }

    public function test_transfer_fails_between_different_families(): void
    {
        Bus::fake([SendPointTransferNotification::class]);

        $sender = User::factory()->inFamily(7, 1)->create(['points' => 500]);
        $this->actingAs($sender);
        $receiver = User::factory()->inFamily(8, 1)->create(['points' => 0]);
        $this->giveLastMonthGains($sender, 1000);

        $this->expectExceptionMessage('same family');

        $this->service()->transferPoints([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'points' => 100,
        ]);
    }

    public function test_self_transfer_is_rejected(): void
    {
        Bus::fake([SendPointTransferNotification::class]);

        $sender = User::factory()->inFamily(7, 1)->create(['points' => 500]);
        $this->actingAs($sender);
        $this->giveLastMonthGains($sender, 1000);

        try {
            $this->service()->transferPoints([
                'sender_id' => $sender->id,
                'receiver_id' => $sender->id,
                'points' => 100,
            ]);
            $this->fail('Expected an exception for self transfer.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('yourself', $e->getMessage());
        }

        $this->assertSame(500, $sender->fresh()->points);
    }
}
