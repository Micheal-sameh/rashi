<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Flags settings without which revoking a user on the Avarewase SSO does not
 * actually log them out here. Run by deploy.sh after config is cached.
 */
class CheckSsoConfig extends Command
{
    protected $signature = 'sso:check-config';

    protected $description = 'Check that SSO back-channel logout is fully configured';

    public function handle(): int
    {
        $problems = [];

        if (config('avarewase-sso.logout_webhook.enabled') && ! config('avarewase-sso.logout_webhook.secret')) {
            $problems[] = 'AVAREWASE_SSO_LOGOUT_SECRET is empty: the logout webhook rejects every call (501), so revoking a user on the SSO has no effect here.';
        }

        if (config('session.driver') !== 'database') {
            $problems[] = 'SESSION_DRIVER is "'.config('session.driver').'", not "database": the logout webhook cannot end a revoked admin\'s open browser session.';
        }

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        if ($problems === []) {
            $this->info('SSO logout configuration OK.');

            return self::SUCCESS;
        }

        return self::FAILURE;
    }
}
