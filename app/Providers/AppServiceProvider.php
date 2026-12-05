<?php

namespace App\Providers;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Http\Controllers\Auth\RashiAvarewaseLogoutWebhookController;
use App\View\Composers\SidebarComposer;
use Avarewase\SsoClient\Contracts\ProvisionsAvarewaseUsers;
use Avarewase\SsoClient\Http\Controllers\AvarewaseLogoutWebhookController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProvisionsAvarewaseUsers::class, RashiAvarewaseUserProvisioner::class);
        $this->app->bind(AvarewaseLogoutWebhookController::class, RashiAvarewaseLogoutWebhookController::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS
        if (config('app.env') !== 'local') {
            URL::forceScheme('https');
        }

        // Surface N+1 queries: lazy loading throws outside production
        Model::preventLazyLoading(! $this->app->isProduction());

        View::composer('layouts.sideBar', SidebarComposer::class);
    }
}
