<?php

namespace App\Http\Requests;

use App\Models\QuizQuestion;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Optional: the current image is kept when no new one is sent.
            'question_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
            'question' => 'nullable|string',
            'quiz_id' => 'sometimes|integer',
            'points' => 'required|integer|min:1',
            'answers' => 'required|array|min:2|max:4',
            'answers.*' => 'required|string|max:255',
            'correct' => [
                'bail',
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    if (! array_key_exists((int) $value, (array) $this->input('answers'))) {
                        $fail(__('validation.in', ['attribute' => $attribute]));
                    }
                },
            ],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (filled($this->input('question')) || $this->hasFile('question_image')) {
                return;
            }

            // Without a text, the question needs to keep an image.
            $keepsImage = ! $this->has('remove_image')
                && QuizQuestion::find($this->route('id'))?->hasMedia('question_image');

            if (! $keepsImage) {
                $validator->errors()->add('question', __('validation.required_without', [
                    'attribute' => 'question',
                    'values' => 'question image',
                ]));
            }
        });
    }
}
