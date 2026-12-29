<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class LinkSsoAccount extends Command
{
    protected $signature = 'sso:link {membership_code : The rashi account} {sub : The SSO user id}';

    protected $description = 'Link a staff account to its SSO identity, which sign-in never does by itself';

    public function handle(): int
    {
        $user = User::where('membership_code', $this->argument('membership_code'))->first();
        $sub = (string) $this->argument('sub');

        if (! $user) {
            $this->error('No account has this membership code.');

            return self::FAILURE;
        }

        if ($user->avarewase_sub !== null || User::where('avarewase_sub', $sub)->exists()) {
            $this->error('This account or this SSO identity is already linked.');

            return self::FAILURE;
        }

        $user->forceFill(['avarewase_sub' => $sub])->save();
        $this->info("Linked {$user->name}.");

        return self::SUCCESS;
    }
}
