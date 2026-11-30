<?php

namespace App\Jobs\Concerns;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;

trait UsesFirebaseMessaging
{
    /**
     * Seconds to wait between retries (after attempt 1, 2, 3...).
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    protected function messaging(): Messaging
    {
        $credentials = (string) config('firebase.projects.app.credentials');

        // Relative paths (e.g. "storage/app/firebase.json") are resolved from the base path.
        if ($credentials !== '' && ! preg_match('#^([a-zA-Z]:[\\\\/]|/)#', $credentials)) {
            $credentials = base_path($credentials);
        }

        return (new Factory)->withServiceAccount($credentials)->createMessaging();
    }

    /**
     * Never log a full device token.
     */
    protected function maskToken(string $token): string
    {
        return '...'.substr($token, -6);
    }
}
