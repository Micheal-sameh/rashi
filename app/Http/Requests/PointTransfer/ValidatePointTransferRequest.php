<?php

namespace App\Http\Requests\PointTransfer;

use Illuminate\Foundation\Http\FormRequest;

class ValidatePointTransferRequest extends FormRequest
{
    // Admin-only access is enforced by the route's role:admin middleware.
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sender_id' => 'required|exists:users,id',
            'receiver_id' => 'required|exists:users,id',
            'points' => 'required|integer|min:1',
        ];
    }
}
