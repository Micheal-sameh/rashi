<?php

namespace App\Jobs;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Repositories\CompetitionRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckCompetitionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public $timeout = 120;

    public function failed(\Throwable $e): void
    {
        Log::error('CheckCompetitionsJob failed: '.$e->getMessage());
    }

    /**
     * Execute the job.
     */
    public function handle(CompetitionRepository $competitionRepository): void
    {
        Log::info('Check started.');

        $competitionRepository->checkCompetition();

        Log::info('Checking active competitions and users who have not solved them...');

        // Get active competitions
        $activeCompetitions = Competition::where('status', CompetitionStatus::ACTIVE)
            ->with(['quizzes.questions', 'groups.users'])
            ->get();
        Log::info('Active competitions: '.$activeCompetitions->count());

        foreach ($activeCompetitions as $competition) {
            Log::info("Checking competition: {$competition->id}");

            // Get all users in the groups associated with this competition
            $usersInGroups = $competition->groups->flatMap->users->unique('id');

            $totalQuestions = $competition->quizzes->sum(fn ($quiz) => $quiz->questions->count());
            Log::info("Total questions in competition: {$totalQuestions}");

            // One grouped query for all users instead of one count per user
            $answeredByUser = DB::table('user_answers')
                ->join('quiz_questions', 'user_answers.quiz_question_id', '=', 'quiz_questions.id')
                ->join('quizzes', 'quiz_questions.quiz_id', '=', 'quizzes.id')
                ->where('quizzes.competition_id', $competition->id)
                ->whereIn('user_answers.user_id', $usersInGroups->pluck('id'))
                ->groupBy('user_answers.user_id')
                ->selectRaw('user_answers.user_id as user_id, COUNT(DISTINCT quiz_questions.id) as answered')
                ->pluck('answered', 'user_id');

            $usersNotSolved = $usersInGroups
                ->filter(fn ($user) => (int) ($answeredByUser[$user->id] ?? 0) < $totalQuestions)
                ->pluck('id');

            if ($usersNotSolved->isNotEmpty()) {
                // Placeholder: only logs ids/counts. Notification logic is not implemented yet.
                Log::info('Users who have not solved this competition', [
                    'competition_id' => $competition->id,
                    'count' => $usersNotSolved->count(),
                    'user_ids' => $usersNotSolved->all(),
                ]);
            } else {
                Log::info('All users in this competition have solved it.');
            }
        }

        Log::info('Check completed.');
    }
}
