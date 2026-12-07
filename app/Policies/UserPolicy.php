<?php

namespace App\Policies;

use App\Models\PointTransfer;
use App\Models\User;

class UserPolicy
{
    /**
     * Only admins may list all users.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Full profile: admins or the user themself.
     */
    public function view(User $user, User $target): bool
    {
        return $user->id === $target->id || $user->hasRole('admin');
    }

    /**
     * Limited profile: members of the same family (same family code).
     */
    public function viewFamilyMember(User $user, User $target): bool
    {
        $familyCode = PointTransfer::extractFamilyCode((string) $user->membership_code);

        return $familyCode !== null
            && $familyCode !== ''
            && PointTransfer::extractFamilyCode((string) $target->membership_code) === $familyCode;
    }
}
