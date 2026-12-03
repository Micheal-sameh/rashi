<?php

namespace App\Http\Requests\PointTransfer;

use Illuminate\Foundation\Http\FormRequest;

class MaxTransferablePointTransferRequest extends FormRequest
{
    // Admin-only access is enforced by the route's role:admin middleware.
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => 'required|exists:users,id',
        ];
    }
}
