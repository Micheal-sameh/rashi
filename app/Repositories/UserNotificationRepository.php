<?php

namespace App\Repositories;

use App\Models\UserNotification;

class UserNotificationRepository extends BaseRepository
{
    public function __construct(UserNotification $model)
    {
        parent::__construct($model);
    }

    protected function model(): string
    {
        return UserNotification::class;
    }

    public function createUserNotification(array $data)
    {
        // No push here: callers (NotificationRepository) send the push themselves
        // with the real title, so firing one here too made every device get two.
        return $this->model->create($data);
    }

    public function getUserNotifications(int $limit = 10)
    {
        return $this->model->with('notification.subject')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    public function markAllUserNotificationsAsRead(): int
    {
        return $this->model->where('user_id', auth()->id())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }
}
