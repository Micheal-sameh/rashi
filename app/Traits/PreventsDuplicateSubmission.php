<?php

namespace App\Traits;

use Closure;
use Illuminate\Support\Facades\Cache;

trait PreventsDuplicateSubmission
{
    /**
     * Run $callback unless the same user sent the same payload for this action
     * in the last few seconds (double click, double tap or a quick resend).
     * A failed attempt frees the lock, so it can be retried at once.
     *
     * @return mixed the callback's result, or null for a duplicate
     */
    protected function submitOnce(string $action, array $payload, Closure $callback): mixed
    {
        ksort($payload);
        $payload = array_map(fn ($value) => (string) $value, $payload);

        $lock = Cache::lock('submit:'.$action.':'.auth()->id().':'.hash('sha256', json_encode($payload)), 5);

        if (! $lock->get()) {
            return null;
        }

        try {
            return $callback();
        } catch (\Throwable $e) {
            $lock->release();

            throw $e;
        }
    }
}
