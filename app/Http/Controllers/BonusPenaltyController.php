<?php

namespace App\Http\Controllers;

use App\Models\BonusPenalty;
use App\Services\BonusPenaltyService;
use Illuminate\Http\Request;

class BonusPenaltyController extends Controller
{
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
        $bonusPenalty = BonusPenalty::findOrFail($id);

        try {
            $this->bonusPenaltyService->approve($bonusPenalty);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', 'This bonus/penalty has already been processed.');
        }

        return redirect()->back()->with('success', 'Bonus/Penalty approved successfully.');
    }

    /**
     * Reject a bonus/penalty
     */
    public function reject($id)
    {
        $bonusPenalty = BonusPenalty::findOrFail($id);

        try {
            $this->bonusPenaltyService->reject($bonusPenalty);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', 'This bonus/penalty has already been processed and cannot be rejected.');
        }

        return redirect()->back()->with('success', 'Bonus/Penalty rejected and deleted successfully.');
    }

    /**
     * Show create form
     */
    public function create()
    {
        return view('bonus-penalties.create');
    }

    /**
     * Store a new bonus/penalty
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'type' => 'required|in:1,2',
            'points' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $this->bonusPenaltyService->store($validated);

        return redirect()->route('bonus-penalties.index')->with('success', 'Bonus/Penalty created successfully');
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
