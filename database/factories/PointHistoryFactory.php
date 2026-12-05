<?php

namespace Database\Factories;

use App\Models\PointTransfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PointHistory>
 */
class PointHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount' => 10,
            'points' => 0,
            'score' => 0,
            'subject_id' => PointTransfer::factory(),
            'subject_type' => PointTransfer::class,
        ];
    }
}
