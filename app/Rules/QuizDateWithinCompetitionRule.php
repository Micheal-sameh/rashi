<?php

namespace App\Rules;

use App\Models\Competition;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A quiz date must fall inside its competition. Expects a value already known to be a date.
 */
class QuizDateWithinCompetitionRule implements ValidationRule
{
    public function __construct(protected ?Competition $competition) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $start = $this->competition?->start_at?->toDateString();
        $end = $this->competition?->end_at?->toDateString();
        $date = Carbon::parse($value)->toDateString();

        if (($start && $date < $start) || ($end && $date > $end)) {
            $fail('The quiz date must be between the competition start date ('.$start.') and end date ('.$end.').');
        }
    }
}
