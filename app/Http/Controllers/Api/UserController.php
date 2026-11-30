<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\CreateProfilePicRequest;
use App\Http\Requests\LeaderBoardRequest;
use App\Http\Resources\LeaderBoardResource;
use App\Http\Resources\UserResource;
use App\Models\PointTransfer;
use App\Services\UserService;
use Illuminate\Support\Arr;

class UserController extends BaseController
{
    public function __construct(protected UserService $userService) {}

    public function index()
    {
        if (! auth()->user()->hasRole('admin')) {
            return $this->apiErrorResponse(__('messages.unauthorized'), 403);
        }

        $users = $this->userService->index();

        return $this->respondResource(UserResource::collection($users));
    }

    public function show($id)
    {
        $user = $this->userService->show($id);
        $authUser = auth()->user();

        if ($authUser->id === $user->id || $authUser->hasRole('admin')) {
            return $this->apiResponse(new UserResource($user));
        }

        $familyCode = PointTransfer::extractFamilyCode((string) $authUser->membership_code);

        if (! $familyCode || PointTransfer::extractFamilyCode((string) $user->membership_code) !== $familyCode) {
            return $this->apiErrorResponse(__('messages.unauthorized'), 403);
        }

        $data = Arr::except((new UserResource($user))->resolve(), ['phone', 'email', 'points', 'score']);

        return $this->apiResponse($data);
    }

    public function me()
    {
        $user = $this->userService->show(auth()->id())->load([
            'roles:id,name',
            'media',
            'groups' => function ($q) {
                $q->where('group_id', '!=', 1);
            },
        ]);

        return $this->apiResponse(new UserResource($user));
    }

    public function profilePic(CreateProfilePicRequest $request)
    {
        $user = $this->userService->profilePic($request->image);

        return $this->apiResponse(new UserResource($user));

    }

    public function leaderboard(LeaderBoardRequest $request)
    {
        $users = $this->userService->leaderboard($request->group_id);

        return $this->respondResource(LeaderBoardResource::collection($users));
    }
}
