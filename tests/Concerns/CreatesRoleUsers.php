<?php

namespace Tests\Concerns;

use App\Models\User;
use Spatie\Permission\Models\Role;

trait CreatesRoleUsers
{
    protected function seedRoles(): void
    {
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('user', 'web');
    }

    protected function makeAdmin(array $attributes = []): User
    {
        $this->seedRoles();
        $admin = User::factory()->create($attributes);
        $admin->assignRole('admin');

        return $admin;
    }

    protected function makeUser(array $attributes = []): User
    {
        $this->seedRoles();
        $user = User::factory()->create($attributes);
        $user->assignRole('user');

        return $user;
    }
}
