<?php

namespace App\Providers;

use App\Auth\RashiAvarewaseUserProvisioner;
use App\Enums\BonusPenaltyStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Auth\RashiAvarewaseLogoutWebhookController;
use App\Models\BonusPenalty;
use App\Models\Notification;
use App\Models\Order;
use Avarewase\SsoClient\Contracts\ProvisionsAvarewaseUsers;
use Avarewase\SsoClient\Http\Controllers\AvarewaseLogoutWebhookController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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

        View::composer('layouts.sideBar', function ($view) {
            $currentRoute = request()->route();
            $view->with('activeRoutes', [
                'users' => $currentRoute && $currentRoute->named('users.*'),
                'leaderboard' => $currentRoute && $currentRoute->named('users.leaderboard'),
                'competitions' => $currentRoute && $currentRoute->named('competitions.*'),
                'quizzes' => $currentRoute && $currentRoute->named('quizzes.*'),
                'questions' => $currentRoute && $currentRoute->named('questions.*'),
                'settings' => $currentRoute && $currentRoute->named('settings.*'),
                'groups' => $currentRoute && $currentRoute->named('groups.*'),
                'bonus-penalties' => $currentRoute && $currentRoute->named('bonus-penalties.*'),
                'rewards' => $currentRoute && $currentRoute->named('rewards.*'),
                'orders' => $currentRoute && $currentRoute->named('orders.*'),
                'notifications' => $currentRoute && $currentRoute->named('notifications.*'),
                'about_us' => $currentRoute && $currentRoute->named('about_us.*'),
                'terms' => $currentRoute && $currentRoute->named('terms.*'),
                'social-media' => $currentRoute && $currentRoute->named('social-media.*'),
                'info-videos' => $currentRoute && $currentRoute->named('info-videos.*'),
            ]);

            $user = Auth::user();
            $isAdmin = $user ? $user->hasRole('admin') : false;
            $view->with('isAdmin', $isAdmin);
            $view->with('pendingApprovals', $isAdmin
                ? Cache::remember('layout.pending_approvals', 60, fn () => BonusPenalty::where('status', BonusPenaltyStatus::PENDING_APPROVAL)->count())
                : 0);
            $view->with('pendingOrdersCount', $user
                ? Cache::remember('layout.pending_orders', 60, fn () => Order::where('status', OrderStatus::PENDING)->count())
                : 0);
            $view->with('recentNotifications', $user
                ? Notification::latest()->take(5)->get()
                : collect());
        });
    }
}
