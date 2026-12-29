<?php

namespace App\Http\Requests;

use App\Models\Quiz;
use Illuminate\Foundation\Http\FormRequest;

class QuestionIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'quiz_id' => [
                'bail',
                'required',
                'integer',
                'exists:quizzes,id',
                // The same answer as for a quiz that does not exist.
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! Quiz::readableBy($this->user())->whereKey($value)->exists()) {
                        $fail(__('validation.exists', ['attribute' => $attribute]));
                    }
                },
            ],
        ];
    }
}
