<?php

namespace App\Http\Controllers;

use App\DTOs\RewardCreateDTO;
use App\Http\Requests\AddQuantityRequest;
use App\Http\Requests\RewardCreateRequest;
use App\Models\Service;
use App\Repositories\GroupRepository;
use App\Services\RewardService;

class RewardController extends Controller
{
    public function __construct(
        protected RewardService $rewardService,
        protected GroupRepository $groupRepository,
    ) {}

    public function index()
    {
        $data = $this->rewardService->index();
        $rewards = $data['rewards'];
        $activeRewardsCount = $data['activeRewardsCount'];
        $totalPointsValue = $data['totalPointsValue'];
        $totalQuantity = $data['totalQuantity'];

        return view('rewards.index', compact('rewards', 'activeRewardsCount', 'totalPointsValue', 'totalQuantity'));
    }

    public function create()
    {
        $groups = $this->groupRepository->dropdown();

        $services = Service::orderBy('name')->get();

        return view('rewards.create', compact('groups', 'services'));
    }

    public function store(RewardCreateRequest $request)
    {
        // An unchosen group or service arrives as null, which the DTO does not take.
        $input = new RewardCreateDTO(...array_filter($request->only(
            'name', 'quantity', 'points', 'status', 'group_id', 'service_id'
        ), fn ($value) => $value !== null));

        try {
            $reward = $this->rewardService->store($input, $request->image);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'reward' => $reward,
                ]);
            }

            return redirect()->route('rewards.index')->with('success', __('messages.flash_reward_created'));
        } catch (\Exception $e) {
            report($e);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error_occurred'),
                ], 500);
            }

            return redirect()->route('rewards.index')->with('error', __('messages.error_occurred'));
        }
    }

    public function addQuantity(AddQuantityRequest $request, $id)
    {
        $reward = $this->rewardService->addQuantity($request->quantity, $id);

        return response()->json([
            'success' => true,
            'reward' => $reward,
        ]);
    }

    public function cancel($id)
    {
        $reward = $this->rewardService->cancel($id);

        return response()->json([
            'success' => true,
            'reward' => $reward,
            'status_text' => \App\Enums\RewardStatus::getStringValue($reward->status),
        ]);
    }

    public function activate($id)
    {
        $reward = $this->rewardService->activate($id);

        return response()->json([
            'success' => true,
            'reward' => $reward,
            'status_text' => \App\Enums\RewardStatus::getStringValue($reward->status),
        ]);
    }
}
