<?php

namespace App\Policies;

use App\Models\BonusPenalty;
use App\Models\User;

class BonusPenaltyPolicy
{
    /**
     * Only admins may file a request, as on the dashboard.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Only admins may list every user's bonus/penalties at once.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Admins may list bonus/penalties for any user; everyone else only their own.
     */
    public function listForUser(User $user, int $targetUserId): bool
    {
        return $user->hasRole('admin') || $user->id === $targetUserId;
    }

    /**
     * Admins, or the user the bonus/penalty belongs to, may view it.
     */
    public function view(User $user, BonusPenalty $bonusPenalty): bool
    {
        return $user->hasRole('admin') || (int) $bonusPenalty->user_id === $user->id;
    }
}
