<?php

namespace App\Http\Requests;

use App\Models\Competition;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class CreateCompetitionRequest extends FormRequest
{
    public function rules(): array
    {
        $isUpdate = $this->route('id') !== null;

        return [
            'name' => 'required|string',
            'start_at' => ($isUpdate ? '' : 'required').'|date|after_or_equal:today',
            // On update the form omits unchanged dates, so the range is checked in withValidator().
            'end_at' => ($isUpdate ? '' : 'required').'|date'.($isUpdate ? '' : '|after_or_equal:start_at'),
            'image' => 'image|mimes:png,jpg'.(! $isUpdate ? '|required' : ''),
            'groups' => 'required_without:services|array',
            'groups.*' => 'required|integer|exists:groups,id',
            'services' => 'array',
            'services.*' => 'required|integer|exists:services,id',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $competition = $this->route('id') !== null ? Competition::find($this->route('id')) : null;

            if (! $competition || ! $this->hasAny(['start_at', 'end_at'])
                || $validator->errors()->hasAny(['start_at', 'end_at'])) {
                return;
            }

            $start = Carbon::parse($this->input('start_at', $competition->start_at))->toDateString();
            $end = Carbon::parse($this->input('end_at', $competition->end_at))->toDateString();

            if ($end < $start) {
                $validator->errors()->add('end_at', __('validation.after_or_equal', [
                    'attribute' => 'end at',
                    'date' => $start,
                ]));
            }
        });
    }
}
