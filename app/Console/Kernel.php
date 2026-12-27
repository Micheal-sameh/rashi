<?php

namespace App\Console;

use App\Jobs\CheckCompetitionsJob;
use App\Jobs\CheckTodaysQuizAnswersJob;
use App\Jobs\DeleteOldNotificationsJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        $events = [
            $schedule->job(new CheckCompetitionsJob)->dailyAt('17:00'),
            $schedule->job(new CheckTodaysQuizAnswersJob)->dailyAt('17:00'),
            $schedule->job(new DeleteOldNotificationsJob)->daily(),
            $schedule->command('audit-logs:prune')->daily()->description('audit-logs:prune'),
        ];

        // onOneServer() needs a shared cache store; the file driver is local to one machine.
        $supportsOneServer = config('cache.default') !== 'file';

        foreach ($events as $event) {
            $event->withoutOverlapping()
                ->onFailure(fn () => Log::error('Scheduled task failed: '.$event->description));

            if ($supportsOneServer) {
                $event->onOneServer();
            }
        }
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
