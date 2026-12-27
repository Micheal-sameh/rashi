<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\PointTransfer\FamilyMembersPointTransferRequest;
use App\Http\Requests\PointTransfer\MaxTransferablePointTransferRequest;
use App\Http\Requests\PointTransfer\StorePointTransferRequest;
use App\Http\Requests\PointTransfer\ValidatePointTransferRequest;
use App\Services\PointTransferService;
use App\Traits\PreventsDuplicateSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin-only actions are protected by the role:admin route middleware
 * (see routes/web.php); show() is also open to the users involved.
 */
class PointTransferController extends Controller
{
    use PreventsDuplicateSubmission;

    public function __construct(protected PointTransferService $pointTransferService) {}

    public function index(Request $request)
    {
        $transfers = $this->pointTransferService->index($request->only([
            'search', 'family_code', 'sender_id', 'receiver_id', 'date_from', 'date_to',
        ]));

        return view('point-transfers.index', compact('transfers'));
    }

    public function myTransfers(Request $request)
    {
        $transfers = $this->pointTransferService->getUserTransfers(
            Auth::id(),
            $request->only(['date_from', 'date_to'])
        );

        return view('point-transfers.my-transfers', compact('transfers'));
    }

    public function create(Request $request)
    {
        $familyMembers = $request->filled('family_code')
            ? $this->pointTransferService->getFamilyMembers($request->family_code)
            : null;

        return view('point-transfers.create', compact('familyMembers'));
    }

    public function getFamilyMembers(FamilyMembersPointTransferRequest $request)
    {
        return response()->json([
            'success' => true,
            'members' => $this->pointTransferService->getFamilyMembers($request->family_code),
        ]);
    }

    public function store(StorePointTransferRequest $request)
    {
        try {
            $transfer = $this->submitOnce('point-transfer', $request->validated(),
                fn () => $this->pointTransferService->transferPoints($request->validated()));
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', __('messages.error_occurred'));
        }

        if (! $transfer) {
            return back()->withInput()->with('error', __('messages.duplicate_submission'));
        }

        return redirect()
            ->route('point-transfers.index')
            ->with('success', __('messages.points_transferred_successfully'));
    }

    public function show($id)
    {
        $transfer = $this->pointTransferService->show($id);

        $this->authorize('view', $transfer);

        return view('point-transfers.show', compact('transfer'));
    }

    public function validateTransfer(ValidatePointTransferRequest $request)
    {
        return response()->json($this->pointTransferService->validateTransfer(
            $request->sender_id,
            $request->receiver_id,
            $request->points
        ));
    }

    public function getMaxTransferablePoints(MaxTransferablePointTransferRequest $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->pointTransferService->getMaxTransferablePoints($request->user_id),
        ]);
    }
}
