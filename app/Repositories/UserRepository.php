<?php

namespace App\Repositories;

use App\Enums\BonusPenaltyType;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UserRepository extends BaseRepository
{
    use Concerns\BuildsLeaderboard;

    public function __construct(User $model)
    {
        $this->model = $model;
    }

    public int $perPage = 20;

    public function index($input)
    {
        $query = $this->model->query()->with([
            'roles:id,name',
            'groups:id,name',
            'media:id,model_id,model_type,file_name,collection_name,disk',
        ])->when($input, function ($query) use ($input) {
            $query
                ->when(isset($input->name), fn ($q) => $q->search($input->name))
                ->when(isset($input->group_id), fn ($q) => $q->whereIn('users.id',
                    DB::table('user_groups')->where('group_id', $input->group_id)->select('user_id')
                ))
                ->when(isset($input->service_id), fn ($q) => $q->whereIn('users.id',
                    DB::table('service_user')->where('service_id', $input->service_id)->select('user_id')
                ));
        })
            ->orderBy(in_array($input->sort_by ?? null, User::SORTABLE, true) ? $input->sort_by : 'name', ($input->direction ?? null) === 'desc' ? 'desc' : 'asc')
            ->orderBy('id');

        return $this->execute($query);
    }

    public function show($id)
    {
        return $this->model->findOrFail($id);
    }

    public function profilePic($image)
    {
        $user = $this->findById(Auth::id());
        // The stored name never comes from the client, so the file cannot be served as HTML or SVG.
        $media = $user->addMedia($image)
            ->usingFileName(\Illuminate\Support\Str::random(40).'.'.$image->extension())
            ->toMediaCollection('profile_images');

        // One picture per user: UserResource shows the first one in the collection.
        $user->clearMediaCollectionExcept('profile_images', $media);

        return $user;
    }

    public function updatePoints($data)
    {
        $user = auth()->user();
        // Atomic DB-level increments avoid a lost update when another
        // request (e.g. a transfer, bonus/penalty, or redemption) mutates
        // the same user's balance concurrently.
        $user->increment('points', $data['score']);
        $user->increment('score', $data['score']);

        // Clear cache after update
        Cache::forget('auth_user_'.$user->id);

        return $user;
    }

    public function dropdown()
    {
        return $this->model->orderBy('name')->get(['name', 'id']);
    }

    public function updateGroups($groups, $id)
    {
        $user = $this->findById($id);
        $user->groups()->sync($groups);
        $user->load('groups');

        return $user;
    }

    public function updateRole($role, $id)
    {
        $user = $this->findById($id);
        $user->syncRoles([$role]);
        $user->load('roles');

        return $user;
    }

    public function redeemPoints($points, ?User $user = null)
    {
        $user ??= auth()->user();
        $result = $user->decrement('points', $points);

        // Clear cache after update
        Cache::forget('auth_user_'.$user->id);

        return $result;
    }

    public function returnReward($points, $user_id)
    {
        $user = $this->findById($user_id);

        return $user->increment('points', $points);
    }

    public function bonusAndPenalty($bonus)
    {
        $user = $this->findById($bonus->user_id);
        $isCredit = $bonus->type == BonusPenaltyType::BONUS || $bonus->type == BonusPenaltyType::WELCOME_BONUS;

        if ($isCredit) {
            $user->increment('points', $bonus->points);
        } else {
            $user->decrement('points', $bonus->points);
        }
    }

    public function getAdmins(?string $search = null)
    {
        $query = $this->model->query()->role('admin')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "{$search}%")
                        ->orWhere('email', 'like', "{$search}%")
                        ->orWhere('membership_code', 'like', "{$search}%");
                });
            })
            ->with(['media', 'groups', 'roles:id,name'])
            ->latest();

        return $this->execute($query);
    }

    public function getTotalCount()
    {
        return Cache::remember('users_total_count', 60, fn () => $this->model->count());
    }

    public function getTotalFamilies()
    {
        return $this->model->query()
            ->pluck('membership_code')
            ->map(fn ($code) => User::familyCodeFrom($code))
            ->filter()
            ->unique()
            ->count();
    }

    public function searchFamilies(string $search)
    {
        return $this->model->query()
            ->nameOrCodeStartsWith($search)
            ->get(['membership_code']);
    }

    public function getFamilyMembers(array $familyCodes)
    {
        return $this->model->where(function ($query) use ($familyCodes) {
            foreach ($familyCodes as $code) {
                // "NR" ends the family part, so F1 does not also match F12, F13, ...
                $query->orWhere('membership_code', 'like', $code.'NR%');
            }
        })
            ->orderByRaw("SUBSTRING_INDEX(membership_code, 'F', 1), CAST(SUBSTRING_INDEX(membership_code, 'NR', -1) AS UNSIGNED)")
            ->get(['id', 'name', 'membership_code']);
    }

    public function getFamilyMembersWithGroups(string $familyCode)
    {
        return $this->model->where('membership_code', 'like', $familyCode.'NR%')
            ->with('groups:id,name')
            ->orderByRaw("CAST(SUBSTRING_INDEX(membership_code, 'NR', -1) AS UNSIGNED)")
            ->get(['id', 'name', 'membership_code', 'points', 'score']);
    }
}
