<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class LeaderBoardRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'group_id' => ['nullable', 'integer', 'exists:groups,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->user();

            if (! $this->is('api/*') || ! $this->filled('group_id') || ! $user || $user->hasRole('admin')) {
                return;
            }

            if (! $user->groups()->where('groups.id', $this->integer('group_id'))->exists()) {
                $validator->errors()->add('group_id', __('messages.unauthorized'));
            }
        });
    }
}
