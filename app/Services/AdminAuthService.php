<?php

namespace App\Services;

use App\Models\User;

class AdminAuthService
{
    /**
     * Find an admin by membership code; null when the user is missing or not an admin.
     */
    public function findAdminByMembershipCode(string $membershipCode): ?User
    {
        $user = User::where('membership_code', $membershipCode)->first();

        return $user && $user->hasRole(['admin']) ? $user : null;
    }
}
