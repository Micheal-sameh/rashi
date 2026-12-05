<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reward_id' => Reward::factory(),
            'quantity' => 1,
            'points' => 100,
            'status' => OrderStatus::PENDING,
            'user_id' => User::factory(),
            'servant_id' => null,
        ];
    }
}
