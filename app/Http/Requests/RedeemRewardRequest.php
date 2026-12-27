<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RedeemRewardRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'card' => 'required|string|max:64',
            'reward_id' => 'required|integer|exists:rewards,id',
            'request_id' => 'required|uuid',
        ];
    }
}
