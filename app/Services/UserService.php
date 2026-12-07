<?php

namespace App\Services;

use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(
        protected UserRepository $userRepository,
        protected BonusPenaltyService $bonusPenaltyService
    ) {}

    /**
     * Whether this membership's account is linked to an Avarewase SSO
     * identity. Such accounts may only log in through the SSO, which can
     * revoke them; a QR-code login would bypass that revocation.
     */
    public function requiresSsoLogin(string $membershipCode): bool
    {
        return $this->userRepository->isLinkedToSso($membershipCode);
    }

    public function updateOrcreate($input)
    {
        return DB::transaction(function () use ($input) {
            $user = $this->userRepository->updateOrcreate($input);
            $user->load('roles', 'groups', 'media');

            // Award welcome bonus if user is newly created
            if ($user->wasRecentlyCreated) {
                $this->bonusPenaltyService->welcomeBonus($user);
            }

            return $user;
        });
    }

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

    public function leaderboard($groupId = null)
    {
        $users = $this->userRepository->leaderboard($groupId);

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
