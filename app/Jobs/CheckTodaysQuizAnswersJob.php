<?php

namespace App\Jobs;

use App\Enums\CompetitionStatus;
use App\Models\Quiz;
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

    public $tries = 3;

    public $timeout = 120;

    public function failed(\Throwable $e): void
    {
        Log::error('CheckTodaysQuizAnswersJob failed: '.$e->getMessage());
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('Checking users who have not answered today\'s quiz in active competitions...');

        // Get today's quizzes in active competitions
        $todaysQuizzes = Quiz::whereDate('date', today())
            ->whereHas('competition', function ($query) {
                $query->where('status', CompetitionStatus::ACTIVE);
            })
            ->with(['competition.groups.users', 'questions'])
            ->get();

        if ($todaysQuizzes->isEmpty()) {
            Log::info('No quizzes scheduled for today in active competitions.');

            return;
        }

        Log::info('Found '.$todaysQuizzes->count().' quiz(es) for today.');

        foreach ($todaysQuizzes as $quiz) {
            Log::info("Checking quiz: {$quiz->id} (Competition: {$quiz->competition_id})");

            $totalQuestions = $quiz->questions->count();
            Log::info("Total questions: {$totalQuestions}");

            // Get all users in the groups associated with this competition
            $usersInGroups = $quiz->competition->groups->flatMap->users->unique('id');

            // One grouped query for all users instead of one count per user
            $answeredByUser = DB::table('user_answers')
                ->join('quiz_questions', 'user_answers.quiz_question_id', '=', 'quiz_questions.id')
                ->where('quiz_questions.quiz_id', $quiz->id)
                ->whereIn('user_answers.user_id', $usersInGroups->pluck('id'))
                ->groupBy('user_answers.user_id')
                ->selectRaw('user_answers.user_id as user_id, COUNT(DISTINCT quiz_questions.id) as answered')
                ->pluck('answered', 'user_id');

            $usersNotAnswered = $usersInGroups
                ->filter(fn ($user) => (int) ($answeredByUser[$user->id] ?? 0) < $totalQuestions)
                ->pluck('id');

            if ($usersNotAnswered->isNotEmpty()) {
                // Placeholder: only logs ids/counts. Notification logic is not implemented yet.
                Log::info('Users who have not fully answered this quiz', [
                    'quiz_id' => $quiz->id,
                    'count' => $usersNotAnswered->count(),
                    'user_ids' => $usersNotAnswered->all(),
                ]);
            } else {
                Log::info('All users in this competition have fully answered this quiz.');
            }
        }

        Log::info('Check completed.');
    }
}
