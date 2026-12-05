<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    protected static int $sequence = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $n = ++static::$sequence;

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            // Unique and compatible with PointTransfer::extractFamilyCode (E{n}C{n}F{n}...)
            'membership_code' => "E1C1F{$n}NR{$n}",
            'phone' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Put the user in the given family (E1C1F{family}) as member number $member.
     */
    public function inFamily(int $family, int $member): static
    {
        return $this->state(fn () => ['membership_code' => "E1C1F{$family}NR{$member}"]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
