<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\UserAnswerCreateRequest;
use App\Models\PointHistory;
use App\Repositories\PointHistoryRepository;
use App\Repositories\UserRepository;
use App\Services\UserAnswerService;
use Illuminate\Support\Facades\DB;

class UserAnswerController extends BaseController
{
    public function __construct(
        protected UserAnswerService $userAnswerService,
        protected PointHistoryRepository $pointHistoryRepository,
        protected UserRepository $userRepository,
    ) {}

    public function store(UserAnswerCreateRequest $request)
    {
        DB::transaction(function () use ($request) {
            $data = $this->userAnswerService->store($request->validated());

            $this->userRepository->updatePoints($data);
            PointHistory::addRecord(collect($data));
        });

        return $this->apiResponse();
    }
}
