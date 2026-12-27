<?php

namespace App\Http\Requests;

use App\Models\Quiz;
use App\Rules\QuizDateWithinCompetitionRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuizRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            // Optional: the edit form drops the field when the date is unchanged.
            'date' => [
                'bail',
                'date',
                'after_or_equal:today',
                new QuizDateWithinCompetitionRule(Quiz::find($this->route('id'))?->competition),
            ],
            'help' => 'nullable|url:http,https',
        ];
    }
}
