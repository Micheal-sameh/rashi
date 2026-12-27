<?php

namespace App\Http\Requests;

use App\Models\Competition;
use App\Rules\QuizDateWithinCompetitionRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateQuizRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'date' => [
                'bail',
                'required',
                'date',
                'after_or_equal:today',
                new QuizDateWithinCompetitionRule(Competition::find($this->integer('competition_id'))),
            ],
            'competition_id' => 'required|integer|exists:competitions,id',
            'help' => 'nullable|url:http,https',
            'questions' => 'required|array',
            'questions.*.question' => 'required|string',
            'questions.*.points' => 'required|integer|min:1',
            'questions.*.answers' => 'required|array|min:2|max:4',
            'questions.*.answers.*' => 'required|string|max:255',
            'questions.*.correct' => [
                'bail',
                'required',
                'integer',
                // Must be the key of one of this question's answers.
                function ($attribute, $value, $fail) {
                    $index = explode('.', $attribute)[1];

                    if (! array_key_exists((int) $value, (array) $this->input("questions.$index.answers"))) {
                        $fail(__('validation.in', ['attribute' => $attribute]));
                    }
                },
            ],
        ];
    }
}
