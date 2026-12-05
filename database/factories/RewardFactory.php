<?php

namespace Database\Factories;

use App\Enums\RewardStatus;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reward>
 */
class RewardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'quantity' => 10,
            'status' => RewardStatus::ACTIVE,
            'points' => 100,
            'group_id' => Group::factory(),
        ];
    }
}
