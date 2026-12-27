<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin pages sign in with their session, the mobile app with its token.
        Broadcast::routes(['middleware' => ['web', 'auth:web,sanctum']]);

        require base_path('routes/channels.php');
    }
}
