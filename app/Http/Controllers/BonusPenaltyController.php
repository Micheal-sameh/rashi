<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBonusPenaltyRequest;
use App\Models\User;
use App\Services\BonusPenaltyService;
use App\Traits\PreventsDuplicateSubmission;
use Illuminate\Http\Request;

class BonusPenaltyController extends Controller
{
    use PreventsDuplicateSubmission;

    public function __construct(protected BonusPenaltyService $bonusPenaltyService) {}

    /**
     * Display applied bonus/penalties
     */
    public function index(Request $request)
    {
        $filters = [
            'search' => $request->search,
            'created_by' => $request->created_by,
            'user_id' => $request->user_id,
            'type' => $request->type,
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ];

        $bonusPenalties = $this->bonusPenaltyService->getApplied($filters);

        return view('bonus-penalties.index', compact('bonusPenalties'));
    }

    /**
     * Display pending bonus/penalties for approval
     */
    public function pendingList(Request $request)
    {
        $filters = [
            'search' => $request->search,
            'created_by' => $request->created_by,
        ];

        $bonusPenalties = $this->bonusPenaltyService->getPending($filters);

        return view('bonus-penalties.pending', compact('bonusPenalties'));
    }

    /**
     * Approve a bonus/penalty
     */
    public function approve($id)
    {
        $bonusPenalty = $this->bonusPenaltyService->show($id);

        try {
            $this->bonusPenaltyService->approve($bonusPenalty);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', __('messages.flash_bp_already_processed'));
        }

        return redirect()->back()->with('success', __('messages.flash_bp_approved'));
    }

    /**
     * Reject a bonus/penalty
     */
    public function reject($id)
    {
        $bonusPenalty = $this->bonusPenaltyService->show($id);

        try {
            $this->bonusPenaltyService->reject($bonusPenalty);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', __('messages.flash_bp_cannot_reject'));
        }

        return redirect()->back()->with('success', __('messages.flash_bp_rejected'));
    }

    /**
     * Show create form
     */
    public function create(Request $request)
    {
        // A scanned member card opens the redeem page. Admins come back here from it.
        if ($request->filled('card') && ! $request->boolean('manual')) {
            return redirect()->route('redeem.show', ['card' => $request->query('card')]);
        }

        abort_unless($request->user()->hasRole('admin'), 403);

        $selectedUserId = User::where('card_code', (string) $request->string('card'))->value('id');

        return view('bonus-penalties.create', compact('selectedUserId'));
    }

    /**
     * Store a new bonus/penalty
     */
    public function store(StoreBonusPenaltyRequest $request)
    {
        $bonusPenalty = $this->submitOnce('bonus-penalty', $request->validated(),
            fn () => $this->bonusPenaltyService->store($request->validated()));

        if (! $bonusPenalty) {
            return back()->withInput()->with('error', __('messages.duplicate_submission'));
        }

        return redirect()->route('bonus-penalties.index')->with('success', __('messages.flash_bp_created'));
    }

    /**
     * Show a single bonus/penalty
     */
    public function show($id)
    {
        $bonusPenalty = $this->bonusPenaltyService->show($id);

        return view('bonus-penalties.show', compact('bonusPenalty'));
    }
}
