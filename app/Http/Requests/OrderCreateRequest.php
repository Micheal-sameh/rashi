<?php

namespace App\Http\Requests;

use App\Rules\CanBuyRewardRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class OrderCreateRequest extends FormRequest
{
    public function rules(): array
    {
        // JSON true passes 'integer' and 'exists', and then skips the reward checks.
        $notBoolean = function (string $attribute, mixed $value, Closure $fail) {
            if (is_bool($value)) {
                $fail(__('validation.integer', ['attribute' => $attribute]));
            }
        };

        return [
            'reward_id' => ['bail', 'required', $notBoolean, 'integer', 'exists:rewards,id'],
            'quantity' => ['bail', 'required', $notBoolean, 'integer', 'gt:0', new CanBuyRewardRule($this->reward_id)],
        ];
    }
}
