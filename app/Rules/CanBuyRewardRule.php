<?php

namespace App\Rules;

use App\Enums\RewardStatus;
use App\Models\Reward;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CanBuyRewardRule implements ValidationRule
{
    public function __construct(protected mixed $reward_id) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($this->reward_id) || ! is_numeric($value)) {
            return;
        }

        $reward = Reward::find((int) $this->reward_id);
        if (! $reward) {
            return;
        }

        if ((int) $reward->status !== RewardStatus::ACTIVE) {
            $fail(__('messages.quantity_not_enough'));

            return;
        }

        $quantity = (int) $value;
        // Same scoping as the API reward listing: users with groups may only
        // buy rewards that belong to one of their groups.
        $userGroupIds = auth()->user()?->groups()->pluck('groups.id') ?? collect();
        if ($userGroupIds->isNotEmpty() && ! $userGroupIds->contains($reward->group_id)) {
            $fail(__('messages.not_found'));

            return;
        }
        $total_price = $reward->points * $quantity;
        // Read from the database: the cached or already loaded user may hold an old balance.
        $balance = User::whereKey(auth()->id())->value('points');
        if ($balance === null || $balance < $total_price) {
            $fail(__('messages.points_not_enough'));
        }

        if ($reward->quantity < $quantity) {
            $fail(__('messages.quantity_not_enough'));
        }
    }
}
