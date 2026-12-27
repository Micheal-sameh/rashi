<?php

namespace App\Listeners;

use App\Enums\BonusPenaltyType;
use App\Events\BonusPenaltyCreated;
use App\Models\BonusPenalty;
use App\Repositories\NotificationRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class SendBonusPenaltyNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        protected NotificationRepository $notificationRepository
    ) {}

    public function handle(BonusPenaltyCreated $event)
    {
        $bonusPenalty = $event->bonusPenalty;

        $isPenalty = $bonusPenalty->type == BonusPenaltyType::PENALTY;
        $typeString = $isPenalty ? 'penalty' : 'bonus';
        $title = $isPenalty ? __('messages.penalty_applied') : __('messages.bonus_awarded');
        $message = match ($bonusPenalty->type) {
            BonusPenaltyType::WELCOME_BONUS => __('messages.welcome_bonus_message'),
            BonusPenaltyType::BONUS => __('messages.bonus_message', ['points' => $bonusPenalty->points, 'reason' => $bonusPenalty->reason]),
            BonusPenaltyType::PENALTY => __('messages.penalty_message', ['points' => $bonusPenalty->points, 'reason' => $bonusPenalty->reason]),
        };

        // All or nothing, so a queue retry never leaves a duplicate notification behind.
        DB::transaction(fn () => $this->notificationRepository->createNotificationForUser(
            $bonusPenalty->user_id,
            [
                'title' => $title,
                'message' => $message,
                'type' => $typeString,
                'subject_type' => BonusPenalty::class,
                'subject_id' => $bonusPenalty->id,
            ],
            [
                'points' => $bonusPenalty->points,
                'reason' => $bonusPenalty->reason,
                'type' => $bonusPenalty->type,
            ]
        ));
    }
}
