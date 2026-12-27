<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /** Deploys run migrations but not seeders, so the role is created here. */
    public function up(): void
    {
        Role::findOrCreate('reward_agent', 'web');
    }

    public function down(): void
    {
        Role::where('name', 'reward_agent')->where('guard_name', 'web')->first()?->delete();
    }
};
