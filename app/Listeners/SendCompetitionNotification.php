<?php

namespace App\Listeners;

use App\Enums\CompetitionStatus;
use App\Events\CompetitionStatusUpdated;
use App\Models\Competition;
use App\Models\Notification;
use App\Models\UserNotification;
use App\Services\FirebaseService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class SendCompetitionNotification implements ShouldQueue
{
    use InteractsWithQueue;

    protected const CHUNK_SIZE = 500;

    /** Queue only once the status change is committed. */
    public $afterCommit = true;

    public function __construct(
        protected FirebaseService $firebaseService
    ) {}

    public function handle(CompetitionStatusUpdated $event)
    {
        if ($event->newStatus != CompetitionStatus::ACTIVE) {
            return;
        }

        $competition = $event->competition;
        $title = __('messages.competition_activated');
        $body = __('messages.competition_activated_body', ['name' => $competition->name]);

        $userIds = DB::table('user_groups')
            ->join('competition_groups', 'competition_groups.group_id', '=', 'user_groups.group_id')
            ->where('competition_groups.competition_id', $competition->id)
            ->distinct()
            ->pluck('user_groups.user_id');

        // Notification and recipient rows are written atomically so a queue
        // retry after a failure never leaves duplicates behind.
        DB::transaction(function () use ($competition, $title, $body, $userIds) {
            $notification = Notification::create([
                'title' => $title,
                'message' => $body,
                'type' => 'success',
                'subject_type' => Competition::class,
                'subject_id' => $competition->id,
                'data' => [
                    'competition_id' => $competition->id,
                    'competition_name' => $competition->name,
                    'start_at' => $competition->start_at,
                    'end_at' => $competition->end_at,
                ],
            ]);

            $existing = UserNotification::where('notification_id', $notification->id)
                ->pluck('user_id');
            $now = now();

            foreach ($userIds->diff($existing)->chunk(self::CHUNK_SIZE) as $chunk) {
                UserNotification::insert($chunk->map(fn ($userId) => [
                    'user_id' => $userId,
                    'notification_id' => $notification->id,
                    'is_read' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            }
        });

        DB::table('fcm_tokens')
            ->whereIn('user_id', $userIds)
            ->distinct()
            ->pluck('token')
            ->chunk(self::CHUNK_SIZE)
            ->each(fn ($tokens) => $this->firebaseService->sendToDevices($tokens->values()->all(), $title, $body));
    }
}
