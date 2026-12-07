<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SsoCallbackRequest extends FormRequest
{
    /**
     * A malformed callback has no meaningful "back" to return to (that would
     * be the SSO's own page), so send failures to the login page instead.
     */
    protected $redirectRoute = 'loginPage';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // The SSO sends either `code` (success) or `error` (e.g. the user
            // cancelled with access_denied), per RFC 6749 §4.1.2.1.
            'code' => 'required_without:error|string',
            'error' => 'sometimes|string|max:255',
        ];
    }
}
