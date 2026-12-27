<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Services\PointTransferService;
use App\Traits\PreventsDuplicateSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PointTransferController extends Controller
{
    use PreventsDuplicateSubmission;

    public function __construct(protected PointTransferService $pointTransferService) {}

    /**
     * Get user's transfer history
     */
    public function myTransfers(Request $request)
    {
        $userId = Auth::id();

        $filters = [
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ];

        $transfers = $this->pointTransferService->getUserTransfers($userId, $filters);

        return response()->json([
            'success' => true,
            'data' => $transfers,
        ]);
    }

    /**
     * Get family members
     */
    public function getFamilyMembers(Request $request)
    {
        $user = Auth::user();

        // Extract family code from user's membership code
        $familyCode = \App\Models\PointTransfer::extractFamilyCode($user->membership_code);

        if (! $familyCode) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid membership code format.',
            ], 400);
        }

        $familyMembers = $this->pointTransferService->getFamilyMembers($familyCode);

        return response()->json([
            'success' => true,
            'data' => $familyMembers,
            'family_code' => $familyCode,
        ]);
    }

    /**
     * Request a transfer (if you want users to initiate transfers)
     */
    public function requestTransfer(Request $request)
    {
        $validated = $request->validate([
            'receiver_id' => ['required', 'exists:users,id', Rule::notIn([Auth::id()])],
            'points' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:255',
        ]);

        // For regular users, they can only send from their own account
        $validated['sender_id'] = Auth::id();

        try {
            $transfer = $this->submitOnce('point-transfer', $validated,
                fn () => $this->pointTransferService->transferPoints($validated));

            if (! $transfer) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.duplicate_submission'),
                ], 409);
            }

            return response()->json([
                'success' => true,
                'message' => 'Points transferred successfully.',
                'data' => $transfer,
            ]);
        } catch (BusinessRuleException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => __('messages.error_occurred'),
            ], 500);
        }
    }

    /**
     * Get transfer details
     */
    public function show($id)
    {
        try {
            $transfer = $this->pointTransferService->show($id);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Transfer not found.',
            ], 404);
        }

        $this->authorize('viewAsParticipant', $transfer);

        // Only the columns a participant needs: never the other party's full record.
        $transfer->load(['sender:id,name,membership_code', 'receiver:id,name,membership_code', 'creator:id,name']);

        return response()->json([
            'success' => true,
            'data' => $transfer,
        ]);
    }

    /**
     * Validate transfer before submission
     */
    public function validateTransfer(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'points' => 'required|integer|min:1',
        ]);

        $validation = $this->pointTransferService->validateTransfer(
            Auth::id(),
            $request->receiver_id,
            $request->points
        );

        return response()->json($validation);
    }

    /**
     * Get maximum transferable points for the authenticated user
     */
    public function getMaxTransferablePoints()
    {
        $maxTransferable = $this->pointTransferService->getMaxTransferablePoints(Auth::id());

        return response()->json([
            'success' => true,
            'data' => $maxTransferable,
        ]);
    }
}
