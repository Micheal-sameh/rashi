<?php

namespace Database\Factories;

use App\Enums\CompetitionStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Competition>
 */
class CompetitionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->sentence(3),
            'start_at' => now()->subDay(),
            'end_at' => now()->addWeek(),
            'status' => CompetitionStatus::ACTIVE,
        ];
    }
}
