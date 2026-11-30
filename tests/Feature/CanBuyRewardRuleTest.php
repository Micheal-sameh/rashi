<?php

namespace Tests\Feature;

use App\Enums\RewardStatus;
use App\Models\Reward;
use App\Models\User;
use App\Rules\CanBuyRewardRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CanBuyRewardRuleTest extends TestCase
{
    use RefreshDatabase;

    private function passes(mixed $rewardId, mixed $quantity): bool
    {
        return Validator::make(
            ['quantity' => $quantity],
            ['quantity' => [new CanBuyRewardRule($rewardId)]]
        )->passes();
    }

    private function actingUserWithPoints(int $points): User
    {
        $user = User::factory()->create();
        $user->forceFill(['points' => $points])->save();
        $this->actingAs($user);

        return $user;
    }

    public function test_does_not_throw_for_nonexistent_reward_and_leaves_failure_to_exists_rule(): void
    {
        $this->actingUserWithPoints(1000);

        $this->assertTrue($this->passes(999999, 1));
    }

    public function test_fails_for_finished_reward(): void
    {
        $this->actingUserWithPoints(1000);
        $reward = Reward::factory()->create(['status' => RewardStatus::FINISHED]);

        $this->assertFalse($this->passes($reward->id, 1));
    }

    public function test_fails_for_insufficient_points(): void
    {
        $this->actingUserWithPoints(10);
        $reward = Reward::factory()->create(['points' => 100]);

        $this->assertFalse($this->passes($reward->id, 1));
    }

    public function test_passes_for_affordable_active_reward(): void
    {
        $this->actingUserWithPoints(1000);
        $reward = Reward::factory()->create(['points' => 100, 'quantity' => 5]);

        $this->assertTrue($this->passes($reward->id, 2));
    }
}
