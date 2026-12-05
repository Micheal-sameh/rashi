<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\PointHistoryRepository;
use Illuminate\Support\Collection;

class UserHistoryService
{
    public function __construct(protected PointHistoryRepository $pointHistoryRepository) {}

    /**
     * Look up a user by name / membership code and return their point history with totals.
     *
     * @return array{user: ?User, pointHistory: Collection, totalCredit: int|float, totalDebit: int|float}
     */
    public function search(?string $search): array
    {
        $result = ['user' => null, 'pointHistory' => collect(), 'totalCredit' => 0, 'totalDebit' => 0];

        if (! $search) {
            return $result;
        }

        $user = User::where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('membership_code', 'like', "%{$search}%");
        })
            ->select('id', 'name', 'membership_code', 'points', 'score')
            ->first();

        if (! $user) {
            return $result;
        }

        $totals = $this->pointHistoryRepository->totalsForUser($user->id);

        return [
            'user' => $user,
            'pointHistory' => $this->pointHistoryRepository->allForUser($user->id),
            'totalCredit' => $totals['credit'],
            'totalDebit' => $totals['debit'],
        ];
    }
}
