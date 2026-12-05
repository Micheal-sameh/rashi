<?php

namespace App\Repositories;

use App\Models\BonusPenalty;
use App\Models\PointHistory;
use App\Models\Quiz;
use App\Models\Returns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PointHistoryRepository extends BaseRepository
{
    public function __construct(PointHistory $model)
    {
        $this->model = $model;
    }

    protected function model(): string
    {
        return PointHistory::class;
    }

    public bool $pagination = true;

    public int $perPage = 10;

    protected function execute(Builder $query): Collection|LengthAwarePaginator
    {
        return $this->pagination ? $query->paginate($this->perPage) : $query->get();
    }

    /**
     * Total credited / debited points for a user, aggregated in the database.
     *
     * @return array{credit: int|float, debit: int|float}
     */
    public function totalsForUser($userId): array
    {
        $creditTypes = [BonusPenalty::class, Quiz::class, Returns::class];
        $placeholders = implode(',', array_fill(0, count($creditTypes), '?'));

        $totals = $this->model->newQuery()
            ->where('user_id', $userId)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN subject_type IN ($placeholders) THEN amount ELSE 0 END), 0) AS total_credit,
                 COALESCE(SUM(CASE WHEN subject_type NOT IN ($placeholders) THEN amount ELSE 0 END), 0) AS total_debit",
                [...$creditTypes, ...$creditTypes]
            )
            ->first();

        return ['credit' => $totals->total_credit, 'debit' => $totals->total_debit];
    }

    /**
     * Full (unpaginated) history of a user, newest first.
     */
    public function allForUser($userId)
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get(['id', 'user_id', 'subject_type', 'subject_id', 'amount', 'created_at']);
    }

    public function userHistory($id)
    {
        $query = $this->model->query()
            ->with(['user:id,name', 'subject'])
            ->where('user_id', $id)
            ->latest();

        return $this->execute($query);
    }
}
