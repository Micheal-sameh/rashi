<?php

namespace App\Repositories\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Leaderboard ranking queries for UserRepository (expects $this->model to be the User model).
 */
trait BuildsLeaderboard
{
    private const LEADERBOARD_USER_COLUMNS = 'u.id, u.name, u.email, u.score, u.points, u.membership_code, u.phone';

    /**
     * @param  bool  $all  web only: every member instead of one page (PDF export)
     */
    public function leaderboard($groupId = null, bool $all = false, ?int $serviceId = null)
    {
        if (! request()->is('api/*')) {
            return $this->webLeaderboard($groupId, $all, $serviceId);
        }

        [$whereClause, $bindings] = $this->apiLeaderboardFilter($groupId);

        if ($whereClause === null) {
            return collect();
        }

        return $this->apiLeaderboard($whereClause, $bindings);
    }

    /**
     * Build the WHERE clause and bindings for API mode.
     * Returns [null, []] when the user has no groups to rank in.
     */
    private function apiLeaderboardFilter($groupId): array
    {
        if (isset($groupId)) {
            return ['WHERE ug.group_id = ?', [$groupId]];
        }

        $userGroupIds = auth()->user()->groups->pluck('id')->toArray();

        if (empty($userGroupIds)) {
            return [null, []];
        }

        $placeholders = implode(',', array_fill(0, count($userGroupIds), '?'));

        return ["WHERE ug.group_id != 1 AND ug.group_id IN ($placeholders)", $userGroupIds];
    }

    /**
     * API mode: top 10 users plus the authenticated user (if outside the top 10), each with their rank.
     */
    private function apiLeaderboard(string $whereClause, array $bindings)
    {
        $results = $this->topUsersWithAuthUser($whereClause, $bindings);
        $ranks = $this->rankUsersByScore($whereClause, $bindings);

        $userIds = collect($results)->pluck('id')->toArray();

        $users = $this->model->whereIn('id', $userIds)
            ->with('media')
            ->get()
            ->keyBy('id');

        // Return users in the same order as the results, with ranks
        return collect($userIds)->map(function ($id) use ($users, $ranks) {
            $user = $users->get($id);
            if ($user) {
                $user->rank = $ranks[$id] ?? null;
            }

            return $user;
        })->filter();
    }

    private function topUsersWithAuthUser(string $whereClause, array $bindings): array
    {
        $columns = self::LEADERBOARD_USER_COLUMNS;

        $top10 = DB::select("
            SELECT DISTINCT {$columns}
            FROM users u
            INNER JOIN user_groups ug ON u.id = ug.user_id
            {$whereClause}
            ORDER BY u.score DESC
            LIMIT 10
        ", $bindings);

        $authUserId = auth()->id();

        if (in_array($authUserId, collect($top10)->pluck('id')->toArray())) {
            return $top10;
        }

        $authUser = DB::select("
            SELECT DISTINCT {$columns}
            FROM users u
            INNER JOIN user_groups ug ON u.id = ug.user_id
            {$whereClause}
            AND u.id = ?
        ", array_merge($bindings, [$authUserId]));

        return array_merge($top10, $authUser);
    }

    /**
     * Rank (1-based) of every user in the filtered group(s), keyed by user id.
     */
    private function rankUsersByScore(string $whereClause, array $bindings): array
    {
        $allUsers = DB::select("
            SELECT DISTINCT u.id, u.score
            FROM users u
            INNER JOIN user_groups ug ON u.id = ug.user_id
            {$whereClause}
            ORDER BY u.score DESC
        ", $bindings);

        $ranks = [];
        foreach ($allUsers as $index => $user) {
            $ranks[$user->id] = $index + 1;
        }

        return $ranks;
    }

    private function webLeaderboard($groupId, bool $all, ?int $serviceId)
    {
        // With nothing chosen, group 1 (everyone). A service alone is not narrowed to a group.
        $targetGroupId = $groupId ?? ($serviceId ? null : 1);

        $query = $this->model->query()
            ->select('id', 'name', 'email', 'membership_code', 'score', 'points')
            ->when($targetGroupId, fn ($q) => $q->whereHas('groups', fn ($g) => $g->where('group_id', $targetGroupId)))
            ->when($serviceId, fn ($q) => $q->whereHas('services', fn ($s) => $s->where('services.id', $serviceId)))
            ->orderBy('score', 'desc')
            ->orderBy('id'); // tie-breaker: keeps pages stable

        $users = $all ? $query->get() : $this->execute($query->with('media'));

        // Ranks continue across pages.
        $offset = $users instanceof LengthAwarePaginator ? ($users->currentPage() - 1) * $users->perPage() : 0;

        $users->each(function ($user, $index) use ($offset) {
            $user->rank = $offset + $index + 1;
        });

        return $users;
    }
}
