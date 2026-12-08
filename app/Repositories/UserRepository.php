<?php

namespace App\Repositories;

use App\DTOs\UserLoginDTO;
use App\Enums\BonusPenaltyType;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserRepository extends BaseRepository
{
    use Concerns\BuildsLeaderboard;

    public function __construct(User $model)
    {
        $this->model = $model;
    }

    protected function model(): string
    {
        return User::class;
    }

    public bool $pagination = true;

    public int $perPage = 20;

    protected function execute(Builder $query): Collection|LengthAwarePaginator
    {
        return $this->pagination ? $query->paginate($this->perPage) : $query->get();
    }

    public function isLinkedToSso(string $membershipCode): bool
    {
        return $this->model->newQuery()
            ->where('membership_code', $membershipCode)
            ->whereNotNull('avarewase_sub')
            ->exists();
    }

    public function updateOrCreate(UserLoginDTO $input): User
    {
        $attributes = [
            'name' => $input->name,
            'phone' => $input->phone,
        ];

        $exists = $this->model->where('membership_code', $input->membership_code)->exists();

        // Only set a password when creating the account, or when the caller
        // actually supplied one. Never overwrite an existing user's password
        // on every login, and never fall back to a known/guessable constant:
        // an account that genuinely needs a password gets a random one, the
        // same way SSO-provisioned accounts do.
        if (! $exists) {
            $attributes['password'] = Hash::make($input->password ?? Str::random(40));
        } elseif ($input->password !== null) {
            $attributes['password'] = Hash::make($input->password);
        }

        $user = $this->model->updateOrCreate(
            [
                'membership_code' => $input->membership_code,
            ],
            $attributes
        );

        if (! $user->roles->isNotEmpty()) {
            $user->assignRole('user');

        }

        $this->assignGroups($input->groups, $user);

        return $user;
    }

    public function index($input)
    {
        $query = $this->model->query()->with([
            'roles:id,name',
            'media:id,model_id,model_type,file_name,collection_name,disk',
        ])->when($input, function ($query) use ($input) {
            $query
                ->when(isset($input->name), fn ($q) => $q->where('name', 'like', $input->name.'%')
                )
                ->when(isset($input->group_id), fn ($q) => $q->whereIn('users.id',
                    DB::table('user_groups')->where('group_id', $input->group_id)->select('user_id')
                ));
        })
            ->orderBy($input->sort_by ?? 'name', $input->direction ?? 'asc');

        return $this->execute($query);
    }

    public function show($id)
    {
        return $this->model->findOrFail($id);
    }

    public function profilePic($image)
    {
        $user = $this->findById(Auth::id());
        $user->addMedia($image)->toMediaCollection('profile_images');

        return $user;
    }

    public function updatePoints($data)
    {
        $user = Cache::get('auth_user_'.auth()->id()) ?? auth()->user();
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

    public function redeemPoints($points)
    {
        $user = Cache::get('auth_user_'.auth()->id()) ?? auth()->user();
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

    protected function assignGroups($group_names, $user)
    {
        $groupIds = Group::whereIn('abbreviation', $group_names)->pluck('id');

        $groupsId = [1];
        if ($groupIds->isNotEmpty()) {
            $groupsId = array_merge($groupsId, $groupIds->toArray());
        }

        $user->groups()->sync($groupsId);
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
            ->with(['media', 'groups'])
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
        return $this->model->where(function ($q) use ($search) {
            $q->where('name', 'like', "{$search}%")
                ->orWhere('membership_code', 'like', "{$search}%");
        })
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
