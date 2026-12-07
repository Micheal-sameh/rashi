<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Auth\Access\Response;

class UserNotificationPolicy
{
    /**
     * Only the recipient may mark a notification as read. Anyone else gets a
     * 404 so the endpoint does not reveal which notification ids exist.
     */
    public function markAsRead(User $user, UserNotification $userNotification): Response
    {
        return (int) $userNotification->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
