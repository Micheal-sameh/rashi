<?php

namespace App\Repositories;

use App\DTOs\RewardCreateDTO;
use App\Enums\RewardStatus;
use App\Models\Reward;
use App\Models\RewardHistory;
use Illuminate\Support\Facades\DB;

class RewardRepository extends BaseRepository
{
    public function __construct(Reward $model)
    {
        $this->model = $model;
    }

    public function index()
    {
        $query = $this->model->query()->with(['media', 'group', 'service']);

        if (request()->is('api/*')) {
            $this->pagination = false;
            $user = auth()->user();
            // Eager load groups to prevent N+1
            $user->loadMissing('groups');
            $groupIds = $user->groups->pluck('id')->toArray();
            $serviceIds = $user->services()->pluck('services.id');
            if ($groupIds || $serviceIds->isNotEmpty()) {
                $query->forMember($groupIds, $serviceIds);
            }
            $query->where('status', RewardStatus::ACTIVE);

        }
        if (! request()->is('api/*')) {
            // The dashboard grid: searched and filtered here so it covers every page, not just the one shown.
            $this->perPage = 12;
            $query->when(request()->string('search')->trim()->value(), fn ($q, $term) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
                ->when(request()->integer('status'), fn ($q, $status) => $q->where('status', $status));
        }
        $query->orderBy('status')->orderByDesc('id');

        return $this->execute($query);
    }

    public function store(RewardCreateDTO $input, $image)
    {
        $reward = $this->model->create([
            'name' => $input->name,
            'quantity' => $input->quantity,
            'status' => $input->status ?? RewardStatus::ACTIVE,
            'points' => $input->points,
            // With neither chosen it stays in group 1, which everyone is in.
            'group_id' => $input->group_id ?? (isset($input->service_id) ? null : 1),
            'service_id' => $input->service_id ?? null,
        ]);
        RewardHistory::addRecord($reward);
        if ($image) {
            $reward->addMedia($image)->toMediaCollection('rewards_images');
        }

        return $reward;
    }

    public function addQuantity($quantity, $id)
    {
        return DB::transaction(function () use ($quantity, $id) {
            $reward = $this->model->whereKey($id)->lockForUpdate()->firstOrFail();
            $reward->update([
                'quantity' => $reward->quantity + $quantity,
                'status' => RewardStatus::ACTIVE,
            ]);

            RewardHistory::addRecord($reward, $quantity);

            return $reward;
        });
    }

    public function cancel($id)
    {
        return DB::transaction(function () use ($id) {
            $reward = $this->model->whereKey($id)->lockForUpdate()->firstOrFail();
            $reward->fill([
                'status' => RewardStatus::CANCELLED,
                'quantity' => 0,
            ]);

            RewardHistory::addRecord($reward, $reward->getOriginal('quantity'));

            $reward->save();

            return $reward;
        });
    }

    public function activate($id)
    {
        return DB::transaction(function () use ($id) {
            $reward = $this->model->whereKey($id)->lockForUpdate()->firstOrFail();
            $reward->update([
                'status' => RewardStatus::ACTIVE,
            ]);

            RewardHistory::addRecord($reward);

            return $reward;
        });
    }

    public function redeemPoints($reward, $quantity)
    {
        $status = $reward->quantity - $quantity <= 0
        ? RewardStatus::FINISHED
        : $reward->status;

        $reward->update([
            'quantity' => $reward->quantity - $quantity,
            'status' => $status,
        ]);
    }

    public function returnRewards($reward, $quantity)
    {
        // Only a reward that sold out comes back on sale; a cancelled or
        // inactive reward stays that way when an order's stock is returned.
        $reward->update([
            'quantity' => $reward->quantity + $quantity,
            'status' => (int) $reward->status === RewardStatus::FINISHED ? RewardStatus::ACTIVE : $reward->status,
        ]);
    }

    /** @return array<int, int> number of rewards per status */
    public function countByStatus(): array
    {
        return $this->model->query()->selectRaw('status, count(*) as total')->groupBy('status')
            ->pluck('total', 'status')->map(fn ($total) => (int) $total)->all();
    }

    public function countActiveRewards(): int
    {
        return $this->model->where('status', RewardStatus::ACTIVE)->count();
    }

    public function calculateTotalPointsValue(): int
    {
        return $this->model->where('status', RewardStatus::ACTIVE)
            ->sum(DB::raw('points * quantity'));
    }

    public function calculateTotalQuantity(): int
    {
        return $this->model->where('status', RewardStatus::ACTIVE)
            ->sum('quantity');
    }
}
