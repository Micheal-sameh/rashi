<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Jobs\SendPointTransferNotification;
use App\Models\PointHistory;
use App\Models\PointTransfer;
use App\Models\User;
use App\Repositories\PointTransferRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PointTransferService
{
    private const TRANSFER_FEE_PERCENTAGE = 0.10;

    public function __construct(
        protected PointTransferRepository $pointTransferRepository,
        protected UserRepository $userRepository,
        protected PointTransferLimitCalculator $limitCalculator,
    ) {}

    /**
     * Get all point transfers with filters
     */
    public function index(array $filters = [])
    {
        return $this->pointTransferRepository->index($filters);
    }

    /**
     * Get transfers for a specific user
     */
    public function getUserTransfers(int $userId, array $filters = [])
    {
        return $this->pointTransferRepository->getUserTransfers($userId, $filters);
    }

    /**
     * Get transfers for a specific family
     */
    public function getFamilyTransfers(string $familyCode, array $filters = [])
    {
        return $this->pointTransferRepository->getFamilyTransfers($familyCode, $filters);
    }

    /**
     * Get family members for dropdown
     */
    public function getFamilyMembers(string $familyCode)
    {
        return $this->pointTransferRepository->getFamilyMembers($familyCode);
    }

    /**
     * Transfer points between family members
     *
     * @param  array  $data  ['sender_id', 'receiver_id', 'points', 'reason']
     *
     * @throws BusinessRuleException
     */
    public function transferPoints(array $data): PointTransfer
    {
        try {
            DB::beginTransaction();

            [$sender, $receiver] = $this->lockSenderAndReceiver($data['sender_id'], $data['receiver_id']);

            $this->validateFamilyMembership($sender, $receiver);

            $transferFee = $this->calculateTransferFee($data['points']);
            $totalDeduction = $data['points'] + $transferFee;

            $this->validateSufficientPoints($sender, $totalDeduction, $data['points'], $transferFee);
            $this->validateTransferLimit($sender->id, $data['points']);
            $this->validateNotSelfTransfer($sender->id, $receiver->id);

            $familyCode = PointTransfer::extractFamilyCode($sender->membership_code);

            $transfer = $this->createTransferRecord($sender, $receiver, $data, $familyCode);
            $this->updateUserPoints($sender, $receiver, $data['points'], $totalDeduction);
            $this->recordPointHistories($sender, $receiver, $transfer, $data['points'], $transferFee);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Point transfer failed: '.$e->getMessage(), [
                'data' => $data,
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        // The points have moved: a failure from here on must not be reported
        // as a failed transfer, or a retry would send them twice.
        try {
            $transfer->load(['sender:id,name,membership_code', 'receiver:id,name,membership_code', 'creator:id,name']);
            SendPointTransferNotification::dispatch($transfer, $sender->id, $receiver->id);
        } catch (\Throwable $e) {
            report($e);
        }

        return $transfer;
    }

    /**
     * Get single transfer by ID
     */
    public function show($id)
    {
        return $this->pointTransferRepository->findByIdWithRelations($id);
    }

    /**
     * Lock the sender and receiver rows for update, in a consistent order
     * (by ascending id) so that two concurrent transfers can never read a
     * stale balance for either user and never deadlock against each other
     * when a transfer is also happening in the opposite direction.
     *
     * @return array{0: User, 1: User}
     *
     * @throws \Exception
     */
    protected function lockSenderAndReceiver(int $senderId, int $receiverId): array
    {
        $orderedIds = [$senderId, $receiverId];
        sort($orderedIds);

        $users = User::whereIn('id', $orderedIds)->lockForUpdate()->get()->keyBy('id');

        if (! $users->has($senderId) || ! $users->has($receiverId)) {
            throw new BusinessRuleException('Sender or receiver not found.');
        }

        return [$users->get($senderId), $users->get($receiverId)];
    }

    /**
     * Validate family membership between sender and receiver
     *
     * @throws \Exception
     */
    protected function validateFamilyMembership(User $sender, User $receiver): void
    {
        $senderFamilyCode = PointTransfer::extractFamilyCode($sender->membership_code);
        $receiverFamilyCode = PointTransfer::extractFamilyCode($receiver->membership_code);

        if (! $senderFamilyCode || ! $receiverFamilyCode) {
            throw new BusinessRuleException('Invalid membership code format.');
        }

        if ($senderFamilyCode !== $receiverFamilyCode) {
            throw new BusinessRuleException('Users must be from the same family to transfer points.');
        }
    }

    /**
     * Calculate transfer fee (10%)
     */
    protected function calculateTransferFee(int $points): int
    {
        return (int) ceil($points * self::TRANSFER_FEE_PERCENTAGE);
    }

    /**
     * Validate sender has sufficient points
     *
     * @throws \Exception
     */
    protected function validateSufficientPoints(User $sender, int $totalDeduction, int $points, int $fee): void
    {
        if ($sender->points < $totalDeduction) {
            throw new BusinessRuleException("Sender does not have enough points. Transfer requires {$totalDeduction} points ({$points} transfer + {$fee} fee).");
        }
    }

    /**
     * Validate transfer does not exceed 30% limit
     *
     * @throws \Exception
     */
    protected function validateTransferLimit(int $senderId, int $points): void
    {
        $transferLimit = $this->getMaxTransferablePoints($senderId);
        $transfersSentThisMonth = $this->limitCalculator->getTransfersSentThisMonth($senderId);
        $totalTransferAmount = $transfersSentThisMonth + $points;

        if ($totalTransferAmount > $transferLimit['max_transferable']) {
            throw new BusinessRuleException("Transfer limit exceeded. You have already sent {$transfersSentThisMonth} points this month. Maximum allowed for the month: {$transferLimit['max_transferable']} points (30% of {$transferLimit['points_gained_last_month']} points gained last month).");
        }
    }

    /**
     * Validate user is not transferring to themselves
     *
     * @throws \Exception
     */
    protected function validateNotSelfTransfer(int $senderId, int $receiverId): void
    {
        if ($senderId === $receiverId) {
            throw new BusinessRuleException('Cannot transfer points to yourself.');
        }
    }

    /**
     * Create transfer record
     */
    protected function createTransferRecord(User $sender, User $receiver, array $data, string $familyCode): PointTransfer
    {
        return $this->pointTransferRepository->store([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'points' => $data['points'],
            'family_code' => $familyCode,
            'reason' => $data['reason'] ?? 'Points Transfer',
            'created_by' => auth()->id() ?? 1,
        ]);
    }

    /**
     * Update points for sender and receiver
     */
    protected function updateUserPoints(User $sender, User $receiver, int $points, int $totalDeduction): void
    {
        $sender->decrement('points', $totalDeduction);
        $receiver->increment('points', $points);
    }

    /**
     * Record point histories for transfer and fee
     */
    protected function recordPointHistories(User $sender, User $receiver, PointTransfer $transfer, int $points, int $fee): void
    {
        // Sender transfer deduction
        $this->createPointHistory([
            'user_id' => $sender->id,
            'amount' => $points,
            'points' => $sender->points,
            'score' => $sender->score,
            'subject_id' => $transfer->id,
            'subject_type' => PointTransfer::class,
        ]);

        // Sender fee deduction
        if ($fee > 0) {
            $this->createPointHistory([
                'user_id' => $sender->id,
                'amount' => $fee,
                'points' => $sender->points,
                'score' => $sender->score,
                'subject_id' => $transfer->id,
                'subject_type' => PointTransfer::class,
            ]);
        }

        // Receiver addition
        $this->createPointHistory([
            'user_id' => $receiver->id,
            'amount' => $points,
            'points' => $receiver->points,
            'score' => $receiver->score,
            'subject_id' => $transfer->id,
            'subject_type' => PointTransfer::class,
        ]);
    }

    /**
     * Create point history record
     */
    protected function createPointHistory(array $data): PointHistory
    {
        return PointHistory::create([
            'user_id' => $data['user_id'],
            'amount' => $data['amount'],
            'points' => $data['points'],
            'score' => $data['score'],
            'subject_id' => $data['subject_id'],
            'subject_type' => $data['subject_type'],
        ]);
    }

    /**
     * Calculate maximum transferable points (30% of last month's gains)
     */
    public function getMaxTransferablePoints(int $userId): array
    {
        return $this->limitCalculator->getMaxTransferablePoints($userId);
    }

    /**
     * Validate transfer request.
     *
     * The result is sent to the client as is, and any member can name any receiver,
     * so it must never carry user records.
     */
    public function validateTransfer(int $senderId, int $receiverId, int $points): array
    {
        try {
            $sender = $this->userRepository->findById($senderId);
            $receiver = $this->userRepository->findById($receiverId);
            $errors = [];

            $errors = array_merge($errors, $this->validateFamilyCodesForValidation($sender, $receiver));
            $errors = array_merge($errors, $this->validatePointsForValidation($sender, $points, $senderId));
            $errors = array_merge($errors, $this->validateSelfTransferForValidation($senderId, $receiverId));

            $transferLimit = $this->getMaxTransferablePoints($senderId);

            return [
                'valid' => empty($errors),
                'errors' => $errors,
                'transfer_limit' => $transferLimit,
            ];
        } catch (BusinessRuleException $e) {
            return [
                'valid' => false,
                'errors' => [$e->getMessage()],
            ];
        } catch (\Exception $e) {
            report($e);

            return [
                'valid' => false,
                'errors' => [__('messages.error_occurred')],
            ];
        }
    }

    /**
     * Validate family codes for validation endpoint
     */
    protected function validateFamilyCodesForValidation(User $sender, User $receiver): array
    {
        $errors = [];
        $senderFamilyCode = PointTransfer::extractFamilyCode($sender->membership_code);
        $receiverFamilyCode = PointTransfer::extractFamilyCode($receiver->membership_code);

        if (! $senderFamilyCode || ! $receiverFamilyCode) {
            $errors[] = 'Invalid membership code format.';
        } elseif ($senderFamilyCode != $receiverFamilyCode) {
            $errors[] = 'Users must be from the same family.';
        }

        return $errors;
    }

    /**
     * Validate points for validation endpoint
     */
    protected function validatePointsForValidation(User $sender, int $points, int $senderId): array
    {
        $errors = [];

        $transferFee = $this->calculateTransferFee($points);
        $totalRequired = $points + $transferFee;

        if ($sender->points < $totalRequired) {
            $errors[] = "Sender does not have enough points. Transfer requires {$totalRequired} points ({$points} transfer + {$transferFee} fee).";
        }

        $transferLimit = $this->getMaxTransferablePoints($senderId);
        $transfersSentThisMonth = $this->limitCalculator->getTransfersSentThisMonth($senderId);
        $totalTransferAmount = $transfersSentThisMonth + $points;

        if ($totalTransferAmount > $transferLimit['max_transferable']) {
            $errors[] = "Transfer limit exceeded. You have already sent {$transfersSentThisMonth} points this month. Maximum allowed for the month: {$transferLimit['max_transferable']} points (30% of {$transferLimit['points_gained_last_month']} points gained last month).";
        }

        return $errors;
    }

    /**
     * Validate self transfer for validation endpoint
     */
    protected function validateSelfTransferForValidation(int $senderId, int $receiverId): array
    {
        if ($senderId === $receiverId) {
            return ['Cannot transfer points to yourself.'];
        }

        return [];
    }
}
