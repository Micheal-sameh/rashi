<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\GoogleWalletService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Sends a member's current طايو balance to the card saved in their Google Wallet. */
class SyncGoogleWalletCard implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 3;

    public $backoff = 60;

    public $timeout = 45;

    public function __construct(public int $userId) {}

    public function handle(GoogleWalletService $wallet): void
    {
        // Read when the job runs, so jobs that run out of order still send the latest balance.
        $user = User::find($this->userId);

        if ($user && $wallet->isConfigured()) {
            $wallet->refresh($user);
        }
    }
}
