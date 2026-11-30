<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserDatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            // Never seed a well-known password in production.
            $password = env('SEED_ADMIN_PASSWORD');

            if (empty($password)) {
                $this->command?->warn('SEED_ADMIN_PASSWORD is not set; skipping super_admin seeding in production.');

                return;
            }
        } else {
            $password = env('SEED_ADMIN_PASSWORD', 'password');
        }

        $user = User::create([
            'name' => 'super_admin',
            'email' => 'super_admin@rashi.com',
            'membership_code' => 'E1C1F1NR1',
            'phone' => '01234567890',
            'password' => bcrypt($password),
        ]);
        $user->assignRole('admin');
    }
}
