<?php

namespace App\Services;

use App\Enums\BonusPenaltyStatus;
use App\Enums\BonusPenaltyType;
use App\Events\BonusPenaltyCreated;
use App\Models\BonusPenalty;
use App\Models\PointHistory;
use App\Models\User;
use App\Repositories\BonusPenaltyRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BonusPenaltyService
{
    public function __construct(
        protected BonusPenaltyRepository $bonusPenaltyRepository,
        protected UserRepository $userRepository,
    ) {}

    /**
     * Get list of bonus/penalties with optional user filter
     */
    public function index($user_id = null)
    {
        return $this->bonusPenaltyRepository->index($user_id);
    }

    /**
     * Get applied bonus/penalties with filters
     */
    public function getApplied(array $filters = [])
    {
        return $this->bonusPenaltyRepository->getApplied($filters);
    }

    /**
     * Get pending bonus/penalties for approval
     */
    public function getPending(array $filters = [])
    {
        return $this->bonusPenaltyRepository->getPending($filters);
    }

    /**
     * Store a new bonus/penalty
     */
    public function store(array $data)
    {
        try {
            DB::beginTransaction();

            // Check if creator is admin
            $isAdmin = $this->isAdmin();

            $data['created_by'] = auth()->id() ?? 1;
            $data['status'] = $isAdmin ? BonusPenaltyStatus::APPLIED : BonusPenaltyStatus::PENDING_APPROVAL;
            $data['approved_by'] = $isAdmin ? auth()->id() : null;

            $bonusPenalty = $this->bonusPenaltyRepository->store($data);

            // Only process points if status is applied (auto-approved by admin)
            if ($isAdmin) {
                $this->processPoints($bonusPenalty);
            }

            $this->forgetPendingCount();

            DB::commit();

            return $bonusPenalty;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get single bonus/penalty by ID
     */
    public function show($id)
    {
        return $this->bonusPenaltyRepository->findByIdWithRelations($id);
    }

    /**
     * Approve a bonus/penalty
     */
    public function approve($bonusPenalty)
    {
        return DB::transaction(function () use ($bonusPenalty) {
            $bonusPenalty = $this->lockPending($bonusPenalty);

            $bonusPenalty->status = BonusPenaltyStatus::APPLIED;
            $bonusPenalty->approved_by = auth()->id();
            $bonusPenalty->save();

            $this->processPoints($bonusPenalty);
            $this->forgetPendingCount();

            return $bonusPenalty;
        });
    }

    /**
     * Reject (delete) a pending bonus/penalty
     */
    public function reject($bonusPenalty)
    {
        return DB::transaction(function () use ($bonusPenalty) {
            $bonusPenalty = $this->lockPending($bonusPenalty);

            $bonusPenalty->delete();
            $this->forgetPendingCount();

            return $bonusPenalty;
        });
    }

    /**
     * Re-load the row under a write lock and ensure it is still pending
     */
    protected function lockPending($bonusPenalty): BonusPenalty
    {
        $locked = BonusPenalty::whereKey($bonusPenalty->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->status != BonusPenaltyStatus::PENDING_APPROVAL) {
            throw new \DomainException('This bonus/penalty has already been processed.');
        }

        return $locked;
    }

    protected function forgetPendingCount(): void
    {
        DB::afterCommit(fn () => Cache::forget('layout.pending_approvals'));
    }

    /**
     * Create welcome bonus for new user
     */
    public function welcomeBonus($user)
    {
        try {
            DB::beginTransaction();

            $bonusPenalty = $this->bonusPenaltyRepository->store([
                'user_id' => $user->id,
                'points' => 50,
                'type' => BonusPenaltyType::WELCOME_BONUS,
                'reason' => __('messages.Welcome points'),
                'status' => BonusPenaltyStatus::APPLIED,
                'created_by' => User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->orderBy('id')->value('id') ?? $user->id,
            ]);

            $this->processPoints($bonusPenalty);

            DB::commit();

            return $bonusPenalty;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Process points update and notification (extracted for reusability)
     */
    protected function processPoints($bonusPenalty)
    {
        // Update user points
        $this->userRepository->bonusAndPenalty($bonusPenalty);

        // Add to point history (snapshots the post-change balance)
        PointHistory::addRecord($bonusPenalty);

        // Notify only once the surrounding transaction has committed
        DB::afterCommit(function () use ($bonusPenalty) {
            try {
                event(new BonusPenaltyCreated($bonusPenalty));
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /**
     * Check if current user is admin (not cached, so a demotion takes effect at once)
     */
    protected function isAdmin(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }
}
