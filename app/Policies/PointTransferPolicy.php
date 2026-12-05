<?php

namespace App\Policies;

use App\Models\PointTransfer;
use App\Models\User;

class PointTransferPolicy
{
    /**
     * Admins, or either party of the transfer, may view it.
     */
    public function view(User $user, PointTransfer $transfer): bool
    {
        return $user->hasRole('admin') || $this->isParticipant($user, $transfer);
    }

    /**
     * Only the sender or receiver may view it (API: admins get no special access).
     */
    public function viewAsParticipant(User $user, PointTransfer $transfer): bool
    {
        return $this->isParticipant($user, $transfer);
    }

    private function isParticipant(User $user, PointTransfer $transfer): bool
    {
        return in_array($user->id, [$transfer->sender_id, $transfer->receiver_id], true);
    }
}
