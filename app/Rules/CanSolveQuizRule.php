<?php

namespace App\Rules;

use App\Enums\CompetitionStatus;
use App\Models\Quiz;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CanSolveQuizRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $quiz = Quiz::find((int) $value);

        if (! $quiz) {
            return;
        }

        if ($quiz->isSolved->isNotEmpty()) {
            $fail(__('messages.you_have_already_solved_this_quiz'));
        }

        if (Carbon::parse($quiz->date)->lt(today())) {
            $fail(__('messages.this_quiz_is_no_longer_available_to_solve'));

            return;
        }

        if (Carbon::parse($quiz->date)->startOfDay()->gt(today())) {
            $fail(__('messages.this_quiz_is_no_longer_available_to_solve'));

            return;
        }

        // Points only come from running competitions the user takes part in
        // (same scoping as the API competition listing).
        $competition = $quiz->competition;
        if (! $competition || (int) $competition->status !== CompetitionStatus::ACTIVE) {
            $fail(__('messages.this_quiz_is_no_longer_available_to_solve'));

            return;
        }

        $userGroupIds = auth()->user()?->groups()->pluck('groups.id') ?? collect();
        $userServiceIds = auth()->user()?->services()->pluck('services.id') ?? collect();
        if (($userGroupIds->isNotEmpty() || $userServiceIds->isNotEmpty())
            && ! $competition->newQuery()->whereKey($competition->id)->openTo($userGroupIds, $userServiceIds)->exists()) {
            $fail(__('messages.this_quiz_is_no_longer_available_to_solve'));
        }
    }
}
