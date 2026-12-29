<?php

namespace App\Http\Controllers;

use App\DTOs\UsersFilterDTO;
use App\Exports\UsersExport;
use App\Http\Requests\LeaderBoardRequest;
use App\Http\Requests\UpdateUserGroupRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\Service;
use App\Models\User;
use App\Repositories\GroupRepository;
use App\Repositories\PointHistoryRepository;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected GroupRepository $groupRepository,
        protected PointHistoryRepository $pointHistoryRepository,
    ) {}

    public function index(Request $request)
    {
        $input = new UsersFilterDTO(...$request->only(
            'name', 'group_id', 'service_id', 'sort_by', 'direction'
        ));
        $users = $this->userService->index($input);
        $groups = $this->groupRepository->dropdown();
        $totalUsers = $this->userService->getTotalCount();
        $totalFamilies = $this->userService->getTotalFamilies();

        // $users = UserResource::collection($this->userService->index($input));
        if ($request->is_filter) {
            return view('users.user-table', compact('users'))->render();
        }

        $services = Service::orderBy('name')->get();

        return view('users.index', compact('users', 'groups', 'services', 'totalUsers', 'totalFamilies'));
    }

    public function admins(Request $request)
    {
        $admins = $this->userService->getAdmins($request->search);

        return view('users.admins', compact('admins'));
    }

    public function show($id)
    {
        $user = $this->userService->show($id);
        $points = $this->pointHistoryRepository->userHistory($id);
        $groups = $this->groupRepository->dropdown();
        $roles = Role::pluck('name');

        $services = $user->services()->orderBy('name')->get();

        return view('users.show', compact('user', 'points', 'groups', 'services', 'roles'));
    }

    public function updateGroups(UpdateUserGroupRequest $request, $id)
    {
        $this->userService->updateGroups($request->groups, $id);

        return redirect()->back()->with('success', __('messages.flash_user_updated'));
    }

    /** For a member who forgot their card PIN: the next one they enter becomes theirs. */
    public function resetCardPin($id)
    {
        User::findOrFail($id)->forceFill(['card_pin' => null])->save();

        return redirect()->back()->with('success', __('messages.card_pin_reset'));
    }

    /** For a lost or copied card: the old code stops working. */
    public function resetCardCode($id)
    {
        User::findOrFail($id)->revokeCard();

        return redirect()->back()->with('success', __('messages.card_code_reset'));
    }

    public function updateRole(UpdateUserRoleRequest $request, $id)
    {
        $this->userService->updateRole($request->role, $id);
        Cache::forget('auth_user_'.$id);

        return redirect()->back()->with('success', __('messages.flash_user_updated'));
    }

    public function leaderboard(LeaderBoardRequest $request)
    {
        $users = $this->userService->leaderboard($request->group_id, serviceId: $request->integer('service_id') ?: null);
        $groups = $this->groupRepository->dropdown();
        $services = Service::orderBy('name')->get();

        return view('users.leaderboard', compact('users', 'groups', 'services'));
    }

    public function exportLeaderboard(LeaderBoardRequest $request)
    {
        $users = $this->userService->leaderboard($request->group_id, all: true, serviceId: $request->integer('service_id') ?: null);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'arial',
        ]);

        $html = view('users.leaderboard_pdf', compact('users'))->render();

        // mPDF refuses HTML longer than pcre.backtrack_limit, which a full member list can exceed.
        ini_set('pcre.backtrack_limit', (string) max((int) ini_get('pcre.backtrack_limit'), strlen($html) + 1));
        $mpdf->WriteHTML($html);

        return $mpdf->Output('leaderboard.pdf', 'D');
    }

    public function exportUsers(Request $request)
    {
        $input = new UsersFilterDTO(...$request->only(
            'name', 'group_id', 'service_id', 'sort_by', 'direction'
        ));

        return Excel::download(new UsersExport($input), 'users_'.date('Y-m-d_H-i-s').'.xlsx');
    }
}
