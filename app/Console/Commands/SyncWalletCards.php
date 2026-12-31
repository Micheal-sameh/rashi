<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GoogleWalletService;
use Illuminate\Console\Command;
use Throwable;

class SyncWalletCards extends Command
{
    protected $signature = 'wallet:sync';

    protected $description = 'Send the current balance to every Google Wallet card made so far';

    public function handle(GoogleWalletService $wallet): int
    {
        if (! $wallet->isConfigured()) {
            $this->error('Google Wallet is not configured.');

            return self::FAILURE;
        }

        $updated = $failed = 0;

        if (User::whereNotNull('card_code')->exists()) {
            try {
                $wallet->lockClass();
            } catch (Throwable $e) {
                $failed++;
                report($e);
                $this->warn("Card class: {$e->getMessage()}");
            }
        }

        // Only members who were given a card code can have a card.
        foreach (User::whereNotNull('card_code')->lazyById() as $user) {
            try {
                $updated += (int) $wallet->refresh($user);
            } catch (Throwable $e) {
                $failed++;
                report($e);
                $this->warn("User {$user->id}: {$e->getMessage()}");
            }
        }

        $this->info("Updated {$updated} cards, {$failed} failed.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
