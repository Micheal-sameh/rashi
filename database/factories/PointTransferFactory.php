<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PointTransfer>
 */
class PointTransferFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sender_id' => User::factory(),
            'receiver_id' => User::factory(),
            'points' => 10,
            'family_code' => 'E1C1F1',
            'reason' => 'Points Transfer',
            'created_by' => User::factory(),
        ];
    }
}
