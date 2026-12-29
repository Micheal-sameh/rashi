<?php

namespace App\Jobs;

use App\Enums\CompetitionStatus;
use App\Models\FcmToken;
use App\Models\Notification;
use App\Models\PointHistory;
use App\Models\Quiz;
use App\Models\UserAnswer;
use App\Models\UserNotification;
use App\Services\FirebaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckTodaysQuizAnswersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const CHUNK_SIZE = 500;

    public $tries = 3;

    public $timeout = 120;

    public function failed(\Throwable $e): void
    {
        Log::error('CheckTodaysQuizAnswersJob failed: '.$e->getMessage());
    }

    /**
     * Remind members who have not answered today's quiz, once per quiz per day.
     */
    public function handle(FirebaseService $firebaseService): void
    {
        $quizzes = Quiz::whereDate('date', today())
            ->whereHas('competition', fn ($query) => $query->where('status', CompetitionStatus::ACTIVE))
            ->whereHas('questions')
            ->with('competition')
            ->get();

        foreach ($quizzes as $quiz) {
            $this->remind($quiz, $firebaseService);
        }
    }

    private function remind(Quiz $quiz, FirebaseService $firebaseService): void
    {
        // A retry or a manual run of the command must not notify anyone twice.
        $alreadySent = Notification::where('subject_type', Quiz::class)
            ->where('subject_id', $quiz->id)
            ->whereDate('created_at', today())
            ->exists();

        if ($alreadySent) {
            return;
        }

        // One submission closes the quiz, so a partial answer counts as answered.
        $userIds = $quiz->competition->audience()
            ->whereNotIn('users.id', UserAnswer::select('user_id')
                ->whereIn('quiz_question_id', $quiz->questions()->select('id')))
            ->whereNotIn('users.id', PointHistory::select('user_id')
                ->where('subject_type', Quiz::class)
                ->where('subject_id', $quiz->id))
            ->pluck('users.id');

        if ($userIds->isEmpty()) {
            return;
        }

        $title = __('messages.quiz_reminder');
        $body = __('messages.quiz_reminder_body', ['name' => $quiz->name]);

        DB::transaction(function () use ($quiz, $title, $body, $userIds) {
            $notification = Notification::create([
                'title' => $title,
                'message' => $body,
                'type' => 'info',
                'subject_type' => Quiz::class,
                'subject_id' => $quiz->id,
                'data' => ['quiz_id' => $quiz->id, 'competition_id' => $quiz->competition_id],
            ]);

            $now = now();

            foreach ($userIds->chunk(self::CHUNK_SIZE) as $chunk) {
                UserNotification::insert($chunk->map(fn ($userId) => [
                    'user_id' => $userId,
                    'notification_id' => $notification->id,
                    'is_read' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->values()->all());
            }
        });

        FcmToken::whereIn('user_id', $userIds)
            ->distinct()
            ->pluck('token')
            ->chunk(self::CHUNK_SIZE)
            ->each(fn ($tokens) => $firebaseService->sendToDevices($tokens->values()->all(), $title, $body));

        Log::info('Quiz reminder sent', ['quiz_id' => $quiz->id, 'users' => $userIds->count()]);
    }
}
