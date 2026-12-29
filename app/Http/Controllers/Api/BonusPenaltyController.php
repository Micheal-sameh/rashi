<?php

namespace App\Http\Controllers\Api;

use App\Models\BonusPenalty;
use App\Services\BonusPenaltyService;
use App\Traits\PreventsDuplicateSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BonusPenaltyController extends BaseController
{
    use PreventsDuplicateSubmission;

    public function __construct(protected BonusPenaltyService $bonusPenaltyService) {}

    public function index(Request $request)
    {
        $userId = $request->user_id !== null ? (int) $request->user_id : null;

        if ($userId !== null) {
            $this->authorize('listForUser', [BonusPenalty::class, $userId]);
        } elseif (Auth::user()->cannot('viewAny', BonusPenalty::class)) {
            $userId = Auth::id();
        }

        $bonusPenalties = $this->bonusPenaltyService->index($userId);

        return $this->respondResource(\App\Http\Resources\BonusPenaltyResource::collection($bonusPenalties));
    }

    public function store(Request $request)
    {
        $this->authorize('create', BonusPenalty::class);

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'type' => 'required|in:1,2',
            'points' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $bonusPenalty = $this->submitOnce('bonus-penalty', $validated,
            fn () => $this->bonusPenaltyService->store($validated));

        if (! $bonusPenalty) {
            return $this->apiErrorResponse(__('messages.duplicate_submission'), 409);
        }

        return $this->apiResponse(new \App\Http\Resources\BonusPenaltyResource($bonusPenalty));
    }

    public function show($id)
    {
        $bonusPenalty = $this->bonusPenaltyService->show($id);

        $this->authorize('view', $bonusPenalty);

        return $this->apiResponse(new \App\Http\Resources\BonusPenaltyResource($bonusPenalty));
    }
}
