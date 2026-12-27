<?php

namespace App\Listeners;

use App\Events\FirebaseNotificationSent;
use App\Models\FcmToken;
use App\Services\FirebaseService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendFirebaseNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        protected FirebaseService $firebaseService
    ) {}

    public function handle(FirebaseNotificationSent $event)
    {
        $this->sendFirebaseNotificationToUsers(
            $event->userIds,
            $event->title,
            $event->body,
            $event->data
        );
    }

    /**
     * Send Firebase push notification to multiple users
     */
    protected function sendFirebaseNotificationToUsers(array $userIds, string $title, string $body, array $data = []): void
    {
        try {
            FcmToken::whereIn('user_id', $userIds)
                ->distinct()
                ->pluck('token')
                ->chunk(500)
                ->each(fn ($tokens) => $this->firebaseService->sendToDevices($tokens->values()->all(), $title, $body, $data));
        } catch (\Exception $e) {
            // Log error but don't fail the notification creation
            Log::error('Failed to send Firebase notifications to users', [
                'user_ids' => $userIds,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
