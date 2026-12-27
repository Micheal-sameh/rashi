<?php

namespace App\Services;

use App\Enums\CompetitionStatus;
use App\Models\Service;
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

    public function getCompetitionsFlowchartData(?int $groupId = null, ?int $serviceId = null): array
    {
        $groups = $this->groupRepository->all();
        $services = Service::orderBy('name')->get();

        [$selectedGroup, $selectedService, $selectionName] = $this->selection($groupId, $serviceId);
        $competitions = $selectionName ? $this->fetchCompetitions($groupId, $serviceId) : collect();

        return compact('groups', 'services', 'selectedGroup', 'selectedService', 'selectionName', 'competitions');
    }

    public function getCompetitionsFlowchartPdfData(?int $groupId, ?int $serviceId = null): array
    {
        [$selectedGroup, $selectedService, $selectionName] = $this->selection($groupId, $serviceId);
        $competitions = $this->fetchCompetitions($groupId, $serviceId);

        $counts = [
            'finished' => $competitions->where('status', CompetitionStatus::FINISHED)->count(),
            'active' => $competitions->where('status', CompetitionStatus::ACTIVE)->count(),
            'cancelled' => $competitions->where('status', CompetitionStatus::CANCELLED)->count(),
            'future' => $competitions->where('status', CompetitionStatus::PENDING)->count(),
        ];

        $chartData = $this->flowchartLayout->build($competitions);
        $generatedAt = now()->format('Y-m-d H:i');

        return compact('selectedGroup', 'selectedService', 'selectionName', 'competitions', 'counts', 'chartData', 'generatedAt');
    }

    /** The chosen group and service, and the heading that names them. */
    private function selection(?int $groupId, ?int $serviceId): array
    {
        $group = $groupId ? $this->groupRepository->findById($groupId) : null;
        $service = $serviceId ? Service::findOrFail($serviceId) : null;

        return [$group, $service, collect([$group?->name, $service?->name])->filter()->join(' + ')];
    }

    private function fetchCompetitions(?int $groupId, ?int $serviceId)
    {
        return $this->competitionRepository->getByGroupAndService($groupId, $serviceId)
            ->select(['competitions.id', 'competitions.name', 'competitions.start_at', 'competitions.end_at', 'competitions.status'])
            ->orderBy('start_at', 'asc')
            ->get();
    }
}
