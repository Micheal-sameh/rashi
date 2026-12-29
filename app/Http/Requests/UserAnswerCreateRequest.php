<?php

namespace App\Http\Requests;

use App\Rules\CanSolveQuizRule;
use Illuminate\Foundation\Http\FormRequest;

class UserAnswerCreateRequest extends FormRequest
{
    /** Far more than a quiz holds. */
    private const MAX_QUESTIONS = 200;

    public function rules(): array
    {
        $rules = [
            'quiz_id' => ['required', 'integer', 'exists:quizzes,id', new CanSolveQuizRule],
            'questions' => 'required|array|max:'.self::MAX_QUESTIONS,
        ];

        // Each item costs several queries, so none are checked in an oversized list.
        if (is_array($this->input('questions')) && count($this->input('questions')) > self::MAX_QUESTIONS) {
            return $rules;
        }

        return $rules + [
            'questions.*.question_id' => [
                'required',
                'integer',
                'distinct',
                'exists:quiz_questions,id',
                function ($attribute, $value, $fail) {
                    $quizId = $this->input('quiz_id');
                    $question = \App\Models\QuizQuestion::where('id', $value)->where('quiz_id', $quizId)->first();
                    if (! $question) {
                        $fail(__('messages.the_selected_question_does_not_belong_to_the_specified_quiz'));
                    }
                },
            ],
            'questions.*.answer_id' => [
                'bail',
                'required',
                'integer',
                'exists:question_answers,id',
                function ($attribute, $value, $fail) {
                    $index = explode('.', $attribute)[1];
                    $belongs = \App\Models\QuestionAnswer::whereKey($value)
                        ->where('quiz_question_id', (int) $this->input("questions.$index.question_id"))
                        ->exists();

                    if (! $belongs) {
                        $fail(__('validation.exists', ['attribute' => $attribute]));
                    }
                },
            ],
        ];
    }
}
