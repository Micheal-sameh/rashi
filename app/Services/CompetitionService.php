<?php

namespace App\Services;

use App\Models\Service;
use App\Models\User;
use App\Repositories\CompetitionRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CompetitionService
{
    public function __construct(protected CompetitionRepository $competitionRepository) {}

    public function index()
    {
        $competitions = $this->competitionRepository->index();

        return $competitions;
    }

    public function show($id)
    {
        $competition = $this->competitionRepository->show($id);

        return $competition;
    }

    public function store($input, $image)
    {
        return $this->competitionRepository->store($input, $image);
    }

    public function update($id, $input, $image)
    {
        return $this->competitionRepository->update($id, $input, $image);
    }

    public function cancel($id)
    {
        return $this->competitionRepository->cancel($id);
    }

    public function dropdown()
    {
        return $this->competitionRepository->dropdown();
    }

    public function changeStatus($id)
    {
        return DB::transaction(fn () => $this->competitionRepository->changeStatus($id));
    }

    public function setStatus($id, $status)
    {
        DB::transaction(fn () => $this->competitionRepository->setStatus($id, $status));
    }

    public function getUsersForCompetition($competition, $groupId = null)
    {
        return $this->competitionRepository->getUsersForCompetition($competition, $groupId);
    }

    public function getUsersForCompetitionById($competitionId, $groupId = null, ?int $serviceId = null)
    {
        return $this->competitionRepository->getUsersForCompetitionById($competitionId, $groupId, $serviceId);
    }

    public function getCompetitionWithUserAnswers($competitionId, array $userIds = [])
    {
        return $this->competitionRepository->getCompetitionWithUserAnswers($competitionId, $userIds);
    }

    public function getUserStatsForQuiz($quiz, $userIds = [])
    {
        // Ensure relationships are loaded to prevent N+1
        if (! $quiz->relationLoaded('questions')) {
            $quiz->load(['questions.userAnswers.user', 'questions.userAnswers.answer']);
        }

        $userStats = [];
        foreach ($quiz->questions as $question) {
            foreach ($question->userAnswers as $userAnswer) {
                $userId = $userAnswer->user_id;

                // Skip if filtering by user IDs and this user is not in the list
                if (! empty($userIds) && ! in_array($userId, $userIds)) {
                    continue;
                }

                if (! isset($userStats[$userId])) {
                    $userStats[$userId] = [
                        'name' => $userAnswer->user->name,
                        'total_correct' => 0,
                        'total_points' => 0,
                        'total_questions' => 0,
                    ];
                }
                $userStats[$userId]['total_questions']++;
                if ($userAnswer->answer->is_correct) {
                    $userStats[$userId]['total_correct']++;
                }
                $userStats[$userId]['total_points'] += $userAnswer->points;
            }
        }

        return $userStats;
    }

    public function getCompetitionCounts()
    {
        return $this->competitionRepository->getCompetitionCounts();
    }

    public function getUserAnswersViewData($competitionId, array $userIds = [], $groupId = null, ?int $serviceId = null): array
    {
        $competition = $this->getCompetitionWithUserAnswers($competitionId, $userIds);
        $users = $this->getUsersForCompetitionById($competitionId, $groupId, $serviceId);

        $quizStats = [];
        foreach ($competition->quizzes as $quiz) {
            $quizStats[$quiz->id] = $this->getUserStatsForQuiz($quiz, $userIds);
        }

        return compact('competition', 'users', 'quizStats');
    }

    public function getLeaderboardExportData($competitionId, array $userIds = [], $groupId = null, ?int $serviceId = null): array
    {
        if (empty($userIds) && ($groupId || $serviceId)) {
            $userIds = $this->getUsersForCompetitionById($competitionId, $groupId, $serviceId)
                ->pluck('id')
                ->toArray();

            // An empty list means "no filter" downstream, which would export every
            // group's results under this group's name. Match no one instead.
            if (empty($userIds)) {
                $userIds = [0];
            }
        }

        $competition = $this->getCompetitionWithUserAnswers($competitionId, $userIds)->load('groups', 'services');

        $userStats = $this->sortByPoints($this->totalStatsPerUser($competition, $userIds));
        $userStats = $this->addPrimaryGroup($userStats, $competition);
        $groupRankings = $this->rankByGroup($userStats);

        $selectedGroupName = null;
        if ($groupId) {
            $selectedGroupName = optional($competition->groups->firstWhere('id', (int) $groupId))->name;
        }

        if ($serviceId) {
            $selectedGroupName = collect([$selectedGroupName, Service::find($serviceId)?->name])->filter()->join(' + ');
        }

        $baseFileName = trim($competition->name.($selectedGroupName ? ' - '.$selectedGroupName : ''));

        return compact(
            'competition',
            'userStats',
            'groupRankings',
            'selectedGroupName',
            'baseFileName',
            'userIds',
            'groupId'
        );
    }

    /**
     * Each user's answer totals across every quiz of the competition, keyed by user id.
     */
    private function totalStatsPerUser($competition, array $userIds): array
    {
        $userStats = [];
        foreach ($competition->quizzes as $quiz) {
            foreach ($this->getUserStatsForQuiz($quiz, $userIds) as $userId => $stats) {
                if (! isset($userStats[$userId])) {
                    $userStats[$userId] = [
                        'name' => $stats['name'],
                        'total_correct' => 0,
                        'total_points' => 0,
                        'total_questions' => 0,
                    ];
                }
                $userStats[$userId]['total_correct'] += $stats['total_correct'];
                $userStats[$userId]['total_points'] += $stats['total_points'];
                $userStats[$userId]['total_questions'] += $stats['total_questions'];
            }
        }

        return $userStats;
    }

    /**
     * Highest points first, keeping the keys.
     */
    private function sortByPoints(array $userStats): array
    {
        uasort($userStats, fn ($a, $b) => $b['total_points'] <=> $a['total_points']);

        return $userStats;
    }

    /**
     * Tag each user with their first group among the competition's groups, or with
     * their service when they take part through one.
     */
    private function addPrimaryGroup(array $userStats, $competition): array
    {
        $competitionGroupIds = $competition->groups->pluck('id');
        $competitionServiceIds = $competition->services->pluck('id');
        $usersWithGroups = User::query()
            ->whereIn('id', array_keys($userStats))
            ->with(['groups' => function ($query) use ($competitionGroupIds) {
                $query->whereIn('groups.id', $competitionGroupIds);
            }, 'services' => function ($query) use ($competitionServiceIds) {
                $query->whereIn('services.id', $competitionServiceIds);
            }])
            ->get()
            ->keyBy('id');

        foreach ($userStats as $userId => &$stats) {
            $primaryGroup = optional($usersWithGroups->get($userId))->groups->first();
            $primaryService = $primaryGroup ? null : $usersWithGroups->get($userId)?->services->first();
            $stats['group_id'] = $primaryGroup?->id ?? ($primaryService ? 'service-'.$primaryService->id : null);
            $stats['group_name'] = $primaryGroup?->name ?? $primaryService?->name ?? 'غير محدد';
        }
        unset($stats);

        return $userStats;
    }

    private function rankByGroup(array $userStats): array
    {
        $groupRankings = [];
        foreach ($userStats as $userId => $stats) {
            $groupKey = $stats['group_id'] ?? 'ungrouped';
            if (! isset($groupRankings[$groupKey])) {
                $groupRankings[$groupKey] = [
                    'title' => $stats['group_name'],
                    'users' => [],
                ];
            }

            $groupRankings[$groupKey]['users'][] = array_merge($stats, ['user_id' => $userId]);
        }

        foreach ($groupRankings as &$groupData) {
            usort($groupData['users'], fn ($a, $b) => $b['total_points'] <=> $a['total_points']);
        }
        unset($groupData);

        return $groupRankings;
    }

    /**
     * Quizzes of a competition ordered by date, each tagged finished / active / pending.
     */
    public function getQuizTimeline($competition)
    {
        $today = now()->toDateString();

        return $competition->quizzes
            ->map(function ($quiz) use ($today) {
                $quizDate = Carbon::parse($quiz->date)->toDateString();

                return [
                    'id' => $quiz->id,
                    'name' => $quiz->name,
                    'date' => $quizDate,
                    'status' => match (true) {
                        $quizDate < $today => 'finished',
                        $quizDate === $today => 'active',
                        default => 'pending',
                    },
                ];
            })
            ->values();
    }
}
