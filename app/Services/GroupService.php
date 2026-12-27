<?php

namespace App\Services;

use App\Enums\CompetitionStatus;
use App\Repositories\CompetitionRepository;
use App\Repositories\GroupRepository;
use App\Support\CompetitionFlowchartLayout;

class GroupService
{
    public function __construct(
        protected GroupRepository $groupRepository,
        protected CompetitionRepository $competitionRepository,
        protected CompetitionFlowchartLayout $flowchartLayout,
    ) {}

    public function getCompetitionsFlowchartData(?int $groupId = null): array
    {
        $groups = $this->groupRepository->all();

        $selectedGroup = null;
        $competitions = collect();

        if ($groupId) {
            $selectedGroup = $this->groupRepository->findById($groupId);
            $competitions = $this->fetchGroupCompetitions($groupId);
        }

        return compact('groups', 'selectedGroup', 'competitions');
    }

    public function getCompetitionsFlowchartPdfData(int $groupId): array
    {
        $selectedGroup = $this->groupRepository->findById($groupId);
        $competitions = $this->fetchGroupCompetitions($groupId);

        $counts = [
            'finished' => $competitions->where('status', CompetitionStatus::FINISHED)->count(),
            'active' => $competitions->where('status', CompetitionStatus::ACTIVE)->count(),
            'cancelled' => $competitions->where('status', CompetitionStatus::CANCELLED)->count(),
            'future' => $competitions->where('status', CompetitionStatus::PENDING)->count(),
        ];

        $chartData = $this->flowchartLayout->build($competitions);
        $generatedAt = now()->format('Y-m-d H:i');

        return compact('selectedGroup', 'competitions', 'counts', 'chartData', 'generatedAt');
    }

    private function fetchGroupCompetitions(int $groupId)
    {
        return $this->competitionRepository->getByGroup($groupId)
            ->select(['competitions.id', 'competitions.name', 'competitions.start_at', 'competitions.end_at', 'competitions.status'])
            ->orderBy('start_at', 'asc')
            ->get();
    }
}
