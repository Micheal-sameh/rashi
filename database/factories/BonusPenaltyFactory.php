<?php

namespace Database\Factories;

use App\Enums\BonusPenaltyStatus;
use App\Enums\BonusPenaltyType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BonusPenalty>
 */
class BonusPenaltyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => BonusPenaltyType::BONUS,
            'points' => 10,
            'reason' => fake()->sentence(),
            'created_by' => User::factory(),
            'status' => BonusPenaltyStatus::APPLIED,
        ];
    }

    public function penalty(): static
    {
        return $this->state(fn () => ['type' => BonusPenaltyType::PENALTY]);
    }
}
