<?php

namespace App\Repositories;

use App\Enums\BonusPenaltyType;
use App\Models\BonusPenalty;
use App\Models\PointHistory;
use App\Models\PointTransfer;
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
        // Credit: quiz scores, returns, bonuses and received transfers.
        // Debit: everything else, including penalties and sent transfers and their fees.
        $isCredit = '(subject_type IN (?, ?)
            OR (subject_type = ? AND NOT EXISTS (SELECT 1 FROM bonuses_penalties
                WHERE bonuses_penalties.id = point_histories.subject_id AND bonuses_penalties.type = ?))
            OR (subject_type = ? AND EXISTS (SELECT 1 FROM point_transfers
                WHERE point_transfers.id = point_histories.subject_id AND point_transfers.receiver_id = point_histories.user_id)))';
        $bindings = [Quiz::class, Returns::class, BonusPenalty::class, BonusPenaltyType::PENALTY, PointTransfer::class];

        $totals = $this->model->newQuery()
            ->where('user_id', $userId)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN $isCredit THEN amount ELSE 0 END), 0) AS total_credit,
                 COALESCE(SUM(CASE WHEN $isCredit THEN 0 ELSE amount END), 0) AS total_debit",
                [...$bindings, ...$bindings]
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
