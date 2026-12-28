<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CardPinRequest extends FormRequest
{
    /** Arabic and Persian keyboards type their own digits; they mean the same PIN. */
    protected function prepareForValidation(): void
    {
        $digits = [];
        foreach (['٠١٢٣٤٥٦٧٨٩', '۰۱۲۳۴۵۶۷۸۹'] as $set) {
            $digits += array_combine(mb_str_split($set), range('0', '9'));
        }

        if (is_string($this->input('pin'))) {
            $this->merge(['pin' => strtr($this->input('pin'), $digits)]);
        }
    }

    public function rules(): array
    {
        return ['pin' => ['required', 'string', 'digits:4']];
    }
}
