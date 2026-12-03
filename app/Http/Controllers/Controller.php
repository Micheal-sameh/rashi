<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Validation\Rule as LegacyRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Validator;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Run a record-level rule (e.g. "order can be cancelled") against an id and,
     * when it fails, return the response to send back (JSON for AJAX, redirect otherwise).
     * Returns null when the rule passes.
     */
    protected function failedRuleResponse($id, ValidationRule|LegacyRule $rule)
    {
        $validator = Validator::make(['id' => $id], ['id' => [$rule]]);

        if (! $validator->fails()) {
            return null;
        }

        if (request()->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        return redirect()->back()->withErrors($validator)->withInput();
    }
}
