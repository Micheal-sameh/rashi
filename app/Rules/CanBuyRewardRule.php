<?php

namespace App\Rules;

use App\Enums\RewardStatus;
use App\Repositories\RewardRepository;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;

class CanBuyRewardRule implements ValidationRule
{
    public function __construct(protected mixed $reward_id) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($this->reward_id) || ! is_numeric($value)) {
            return;
        }

        $reward = app(RewardRepository::class)->findById((int) $this->reward_id);
        if (! $reward) {
            return;
        }

        if ((int) $reward->status !== RewardStatus::ACTIVE) {
            $fail(__('messages.quantity_not_enough'));

            return;
        }

        $quantity = (int) $value;
        $user = Cache::get('auth_user_'.auth()->id()) ?? auth()->user();
        $total_price = $reward->points * $quantity;
        if (! $user || $user->points < $total_price) {
            $fail(__('messages.points_not_enough'));
        }

        if ($reward->quantity < $quantity) {
            $fail(__('messages.quantity_not_enough'));
        }
    }
}
