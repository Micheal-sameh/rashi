<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InfoVideoUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'link' => 'required|string|url:http,https|max:2048',
            'appear' => 'required|integer|in:0,1',
        ];
    }
}
