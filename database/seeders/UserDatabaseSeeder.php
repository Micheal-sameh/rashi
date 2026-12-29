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
        // Read through config: env() is empty once the config is cached.
        $password = config('app.seed_admin_password');

        if (empty($password)) {
            // A well-known password is only for a developer's machine and the tests.
            if (! app()->environment('local', 'testing')) {
                $this->command?->warn('SEED_ADMIN_PASSWORD is not set; skipping super_admin seeding.');

                return;
            }

            $password = 'password';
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
