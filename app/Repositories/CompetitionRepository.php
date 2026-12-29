<?php

namespace App\Repositories;

use App\Enums\CompetitionStatus;
use App\Events\CompetitionStatusUpdated;
use App\Jobs\SendCompetitionFinishedReports;
use App\Models\Competition;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CompetitionRepository extends BaseRepository
{
    public function __construct(Competition $model)
    {
        $this->model = $model;
    }

    public function index()
    {
        $query = $this->model->query()
            ->withApiRelations()
            ->where('status', '!=', CompetitionStatus::CANCELLED)
            ->when(request()->is('api/*') && auth()->check(), function ($query) {
                $user = Cache::get('auth_user_'.auth()->id()) ?? auth()->user();
                // From the database: the cached user keeps removed groups for a while.
                $userGroupIds = $user->groups()->pluck('groups.id');

                $userServiceIds = $user->services()->pluck('services.id');

                if (count($userGroupIds) > 0 || $userServiceIds->isNotEmpty()) {
                    $query->openTo($userGroupIds, $userServiceIds);
                }
                $query->where('status', '!=', CompetitionStatus::FINISHED)->orderBy('start_at', 'asc');
            })
            ->when(true, fn ($q) => $q->orderByRaw('
                CASE
                    WHEN status = ? THEN 1
                    WHEN status = ? THEN 2
                    WHEN status = ? THEN 3
                    ELSE 4
                END
            ', [
                CompetitionStatus::ACTIVE,
                CompetitionStatus::PENDING,
                CompetitionStatus::FINISHED,
            ]));

        return $this->execute($query);
    }

    public function show($id)
    {
        return $this->findById($id);
    }

    public function getCompetitionWithUserAnswers($id, array $userIds = [])
    {
        return $this->findById($id)->load([
            'quizzes.questions.answers',
            'quizzes.questions.userAnswers' => function ($query) use ($userIds) {
                if (! empty($userIds)) {
                    $query->whereIn('user_id', $userIds);
                }
                $query->with(['user', 'answer']);
            },
        ]);
    }

    public function store($input, $image)
    {
        $competition = $this->model->create([
            'name' => $input->name,
            'start_at' => Carbon::parse($input->start_at),
            'end_at' => Carbon::parse($input->end_at),
            'status' => $input->start_at > today() ? CompetitionStatus::PENDING : CompetitionStatus::ACTIVE,
        ]);
        $competition->addMedia($image)->toMediaCollection('competitions_images');
        $competition->groups()->sync($input->groups);
        $competition->services()->sync($input->services);

        return $competition;
    }

    public function update($id, $input, $image)
    {
        $competition = $this->findById($id);

        $updateData = ['name' => $input->name];

        // Only update dates if they are provided
        if ($input->has('start_at')) {
            $updateData['start_at'] = Carbon::parse($input->start_at);
        }
        if ($input->has('end_at')) {
            $updateData['end_at'] = Carbon::parse($input->end_at);
        }

        $competition->update($updateData);

        if ($image) {
            $competition->clearMediaCollection('competitions_images');
            $competition->addMedia($image)->toMediaCollection('competitions_images');
        }

        $competition->groups()->sync($input->groups);
        $competition->services()->sync($input->services);

        return $competition;
    }

    public function cancel($id)
    {
        $this->transition($id, [
            CompetitionStatus::PENDING,
            CompetitionStatus::ACTIVE,
            CompetitionStatus::FINISHED,
        ], CompetitionStatus::CANCELLED);
    }

    public function dropdown()
    {
        return $this->model
            ->where('status', '!=', CompetitionStatus::CANCELLED)->get();
    }

    public function changeStatus($id)
    {
        $competition = $this->findById($id);
        $oldStatus = $competition->status;
        $nextStatus = match ($competition->status) {
            CompetitionStatus::PENDING => CompetitionStatus::ACTIVE,
            CompetitionStatus::ACTIVE => CompetitionStatus::FINISHED,
            default => $competition->status,
        };

        $changed = $nextStatus !== $oldStatus ? $this->transition($id, [$oldStatus], $nextStatus) : null;

        if ($changed && $nextStatus == CompetitionStatus::FINISHED) {
            // Dispatch job to send competition finished reports
            SendCompetitionFinishedReports::dispatch($changed->id)->afterCommit();
        }

        // When nothing changed (another request got there first), report what is stored now.
        $competition = $changed ?? $this->model->newQuery()->lockForUpdate()->findOrFail($id);
        $nextStatus = $competition->status;
        // Fire event for status update
        // event(new CompetitionStatusUpdated($competition, $oldStatus, $nextStatus));

        $statusClass = match ($nextStatus) {
            CompetitionStatus::PENDING => 'btn-primary',
            CompetitionStatus::ACTIVE => 'btn-warning',
            CompetitionStatus::FINISHED => 'btn-purple',
            CompetitionStatus::CANCELLED => 'btn-danger',
            default => 'btn-secondary',
        };
        $status = CompetitionStatus::getStringValue($competition->status);

        return compact('status', 'statusClass');
    }

    public function setStatus($id, $status)
    {
        $competition = $this->findById($id);
        $oldStatus = $competition->status;

        // A cancelled competition stays cancelled.
        if ($oldStatus == $status || $oldStatus == CompetitionStatus::CANCELLED) {
            return $competition;
        }

        $changed = $this->transition($id, [$oldStatus], $status);

        // Fire event for status update if set to active
        if ($changed && $status == CompetitionStatus::ACTIVE) {
            event(new CompetitionStatusUpdated($changed, $oldStatus, $status));
        }

        return $changed ?? $competition;
    }

    /**
     * Change the status only if it is still one of the expected ones.
     * Returns the competition when this call changed it, otherwise null.
     */
    protected function transition($id, array $from, int $to): ?Competition
    {
        return DB::transaction(function () use ($id, $from, $to) {
            $competition = $this->model->newQuery()
                ->whereKey($id)
                ->whereIn('status', $from)
                ->lockForUpdate()
                ->first();

            $competition?->update(['status' => $to]);

            return $competition;
        });
    }

    public function checkCompetition()
    {
        $today = now()->startOfDay();

        $toActivate = $this->model
            ->where('status', CompetitionStatus::PENDING)
            ->whereDate('start_at', '<=', $today)
            ->whereDate('end_at', '>=', $today)
            ->pluck('id');

        foreach ($toActivate as $id) {
            if ($competition = $this->transition($id, [CompetitionStatus::PENDING], CompetitionStatus::ACTIVE)) {
                event(new CompetitionStatusUpdated($competition, CompetitionStatus::PENDING, CompetitionStatus::ACTIVE));
            }
        }

        // Never activated and already over: close without notifications or reports.
        $expired = $this->model
            ->where('status', CompetitionStatus::PENDING)
            ->whereDate('end_at', '<', $today)
            ->pluck('id');

        foreach ($expired as $id) {
            $this->transition($id, [CompetitionStatus::PENDING], CompetitionStatus::FINISHED);
        }

        $toFinish = $this->model
            ->where('status', CompetitionStatus::ACTIVE)
            ->whereDate('end_at', '<', $today)
            ->pluck('id');

        foreach ($toFinish as $id) {
            if ($this->transition($id, [CompetitionStatus::ACTIVE], CompetitionStatus::FINISHED)) {
                // Dispatch job to send competition finished reports
                SendCompetitionFinishedReports::dispatch($id)->afterCommit();
            }
        }
    }

    public function getUsersForCompetition($competition, $groupId = null, ?int $serviceId = null)
    {
        $query = $competition->quizzes()
            ->join('quiz_questions', 'quizzes.id', '=', 'quiz_questions.quiz_id')
            ->join('user_answers', 'quiz_questions.id', '=', 'user_answers.quiz_question_id')
            ->join('users', 'user_answers.user_id', '=', 'users.id')
            ->select('users.id', 'users.name')
            ->distinct();

        if ($groupId) {
            $query->join('user_groups', 'users.id', '=', 'user_groups.user_id')
                ->where('user_groups.group_id', $groupId);
        }

        if ($serviceId) {
            $query->whereIn('users.id', DB::table('service_user')->where('service_id', $serviceId)->select('user_id'));
        }

        return $query->orderBy('users.name')->get();
    }

    public function getUsersForCompetitionById($competitionId, $groupId = null, ?int $serviceId = null)
    {
        $competition = $this->findById($competitionId);

        return $this->getUsersForCompetition($competition, $groupId, $serviceId);
    }

    public function getCompetitionCounts()
    {
        $today = now()->toDateString();

        return [
            'active' => $this->model->where('status', CompetitionStatus::ACTIVE)->count(),
            'pending' => $this->model->where('status', CompetitionStatus::PENDING)
                ->whereDate('start_at', '>', $today)
                ->count(),
            'finished' => $this->model->where('status', CompetitionStatus::FINISHED)->count(),
        ];
    }

    /** Competitions linked to the group, to the service, or to both when both are given. */
    public function getByGroupAndService($groupId, $serviceId)
    {
        return $this->model->query()
            ->when($groupId, fn ($q) => $q->whereHas('groups', fn ($g) => $g->where('groups.id', $groupId)))
            ->when($serviceId, fn ($q) => $q->whereHas('services', fn ($s) => $s->where('services.id', $serviceId)));
    }
}
