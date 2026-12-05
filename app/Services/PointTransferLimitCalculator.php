<?php

namespace App\Services;

use App\Enums\BonusPenaltyType;
use App\Models\PointHistory;
use App\Models\PointTransfer;

/**
 * Point statistics behind the monthly transfer cap
 * (a user may send up to MAX_TRANSFER_PERCENTAGE of the points gained last month).
 */
class PointTransferLimitCalculator
{
    public const MAX_TRANSFER_PERCENTAGE = 0.30;

    /**
     * Calculate points gained by user in the last month
     */
    public function getPointsGainedLastMonth(int $userId): int
    {
        [$startDate, $endDate] = $this->getLastMonthDateRange();

        $quizPoints = $this->calculateQuizPoints($userId, $startDate, $endDate);
        $bonusPoints = $this->calculateBonusPoints($userId, $startDate, $endDate);
        $transfersReceived = $this->calculateTransfersReceived($userId, $startDate, $endDate);
        $penaltyPoints = $this->calculatePenaltyPoints($userId, $startDate, $endDate);
        $transfersSent = $this->calculateTransfersSent($userId, $startDate, $endDate);

        return (int) max(0, $quizPoints + $bonusPoints + $transfersReceived - $penaltyPoints - $transfersSent);
    }

    /**
     * Get last month date range
     */
    protected function getLastMonthDateRange(): array
    {
        return [
            now()->subMonth()->startOfMonth(),
            now()->subMonth()->endOfMonth(),
        ];
    }

    /**
     * Calculate quiz points for user
     */
    protected function calculateQuizPoints(int $userId, $startDate, $endDate): int
    {
        return PointHistory::where('user_id', $userId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('subject_type', 'App\\Models\\Quiz')
            ->where('amount', '>', 0)
            ->sum('amount');
    }

    /**
     * Calculate bonus points (excluding penalties)
     */
    protected function calculateBonusPoints(int $userId, $startDate, $endDate): int
    {
        return PointHistory::where('point_histories.user_id', $userId)
            ->whereBetween('point_histories.created_at', [$startDate, $endDate])
            ->where('point_histories.subject_type', 'App\\Models\\BonusPenalty')
            ->join('bonuses_penalties', 'point_histories.subject_id', '=', 'bonuses_penalties.id')
            ->whereIn('bonuses_penalties.type', [BonusPenaltyType::BONUS, BonusPenaltyType::WELCOME_BONUS])
            ->sum('point_histories.amount');
    }

    /**
     * Calculate penalty points
     */
    protected function calculatePenaltyPoints(int $userId, $startDate, $endDate): int
    {
        return PointHistory::where('point_histories.user_id', $userId)
            ->whereBetween('point_histories.created_at', [$startDate, $endDate])
            ->where('point_histories.subject_type', 'App\\Models\\BonusPenalty')
            ->join('bonuses_penalties', 'point_histories.subject_id', '=', 'bonuses_penalties.id')
            ->where('bonuses_penalties.type', BonusPenaltyType::PENALTY)
            ->sum('point_histories.amount');
    }

    /**
     * Calculate transfers received by user
     */
    protected function calculateTransfersReceived(int $userId, $startDate, $endDate): int
    {
        return PointHistory::where('point_histories.user_id', $userId)
            ->where('point_histories.subject_type', PointTransfer::class)
            ->whereBetween('point_histories.created_at', [$startDate, $endDate])
            ->join('point_transfers', function ($join) use ($userId) {
                $join->on('point_histories.subject_id', '=', 'point_transfers.id')
                    ->where('point_transfers.receiver_id', '=', $userId);
            })
            ->sum('point_histories.amount');
    }

    /**
     * Calculate transfers sent by user (including fees)
     */
    protected function calculateTransfersSent(int $userId, $startDate, $endDate): int
    {
        return PointHistory::where('point_histories.user_id', $userId)
            ->where('point_histories.subject_type', PointTransfer::class)
            ->whereBetween('point_histories.created_at', [$startDate, $endDate])
            ->join('point_transfers', function ($join) use ($userId) {
                $join->on('point_histories.subject_id', '=', 'point_transfers.id')
                    ->where('point_transfers.sender_id', '=', $userId);
            })
            ->sum('point_histories.amount');
    }

    /**
     * Get transfers sent by user in current month
     */
    public function getTransfersSentThisMonth(int $userId): int
    {
        $startOfMonth = now()->startOfMonth();
        $now = now();

        return PointHistory::where('point_histories.user_id', $userId)
            ->where('point_histories.subject_type', PointTransfer::class)
            ->whereBetween('point_histories.created_at', [$startOfMonth, $now])
            ->join('point_transfers', function ($join) use ($userId) {
                $join->on('point_histories.subject_id', '=', 'point_transfers.id')
                    ->where('point_transfers.sender_id', '=', $userId);
            })
            ->sum('point_histories.amount');
    }

    /**
     * Calculate maximum transferable points (30% of last month's gains)
     */
    public function getMaxTransferablePoints(int $userId): array
    {
        $pointsGainedLastMonth = $this->getPointsGainedLastMonth($userId);
        $maxTransferable = (int) floor($pointsGainedLastMonth * self::MAX_TRANSFER_PERCENTAGE);

        return [
            'points_gained_last_month' => $pointsGainedLastMonth,
            'max_transferable' => $maxTransferable,
        ];
    }
}
