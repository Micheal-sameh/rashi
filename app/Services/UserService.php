<?php

namespace App\Services;

use App\Repositories\UserRepository;

class UserService
{
    public function __construct(
        protected UserRepository $userRepository,
    ) {}

    public function index($input = null)
    {
        $users = $this->userRepository->index($input);

        return $users;
    }

    public function show($id)
    {
        $user = $this->userRepository->show($id);
        $user->load('roles', 'groups', 'media');

        return $user;
    }

    public function profilePic($image)
    {
        $user = $this->userRepository->profilePic($image);
        $user->load('roles', 'groups', 'media');

        return $user;
    }

    public function updateGroups($groups, $id)
    {
        $user = $this->userRepository->updateGroups($groups, $id);
        $user->load('roles', 'groups', 'media');

        return $user;
    }

    public function updateRole($role, $id)
    {
        $user = $this->userRepository->updateRole($role, $id);
        $user->load('roles', 'groups', 'media');

        return $user;
    }

    public function leaderboard($groupId = null, bool $all = false, ?int $serviceId = null)
    {
        $users = $this->userRepository->leaderboard($groupId, $all, $serviceId);

        return $users;
    }

    public function getAdmins(?string $search = null)
    {
        return $this->userRepository->getAdmins($search);
    }

    public function getTotalCount()
    {
        return $this->userRepository->getTotalCount();
    }

    public function getTotalFamilies()
    {
        return $this->userRepository->getTotalFamilies();
    }
}
