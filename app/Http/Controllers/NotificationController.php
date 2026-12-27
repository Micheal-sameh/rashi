<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendNotificationRequest;
use App\Models\Service;
use App\Repositories\GroupRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationRepository $notificationRepository,
        protected UserRepository $userRepository,
        protected GroupRepository $groupRepository
    ) {}

    public function index()
    {
        $notifications = $this->notificationRepository->index();

        return view('notifications.index', compact('notifications'));
    }

    public function create()
    {
        $users = $this->userRepository->dropdown();
        $groups = $this->groupRepository->dropdown();

        $services = Service::orderBy('name')->get();

        return view('notifications.create', compact('users', 'groups', 'services'));
    }

    public function store(SendNotificationRequest $request)
    {
        $userIds = [];

        if ($request->target_type === 'user') {
            $userIds = [$request->user_id];
        } elseif ($request->target_type === 'group') {
            $userIds = $this->groupRepository->findOrFail($request->group_id)->users->pluck('id')->toArray();
        } elseif ($request->target_type === 'service') {
            $userIds = Service::findOrFail($request->service_id)->users()->pluck('users.id')->toArray();
        }

        $this->notificationRepository->createNotificationForUsers($userIds, __('messages.manual_notification_prefix').' '.$request->message);

        return redirect()->route('notifications.index')->with('success', __('messages.notification_sent_successfully'));
    }
}
