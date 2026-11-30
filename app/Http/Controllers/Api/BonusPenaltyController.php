<?php

namespace App\Http\Controllers\Api;

use App\Services\BonusPenaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BonusPenaltyController extends BaseController
{
    public function __construct(protected BonusPenaltyService $bonusPenaltyService) {}

    public function index(Request $request)
    {
        $userId = $request->user_id;

        if (! Auth::user()->hasRole('admin')) {
            if (isset($userId) && (int) $userId !== (int) Auth::id()) {
                return $this->apiErrorResponse(__('messages.unauthorized'), 403);
            }
            $userId = Auth::id();
        }

        $bonusPenalties = $this->bonusPenaltyService->index($userId);

        return $this->respondResource(\App\Http\Resources\BonusPenaltyResource::collection($bonusPenalties));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'type' => 'required|in:1,2',
            'points' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $bonusPenalty = $this->bonusPenaltyService->store($validated);

        return $this->apiResponse(new \App\Http\Resources\BonusPenaltyResource($bonusPenalty));
    }

    public function show($id)
    {
        $bonusPenalty = $this->bonusPenaltyService->show($id);

        if (! Auth::user()->hasRole('admin') && (int) $bonusPenalty->user_id !== (int) Auth::id()) {
            return $this->apiErrorResponse(__('messages.unauthorized'), 403);
        }

        return $this->apiResponse(new \App\Http\Resources\BonusPenaltyResource($bonusPenalty));
    }
}
