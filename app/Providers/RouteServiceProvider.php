<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/competitions';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            $identifier = strtolower((string) ($request->input('membership_code') ?? $request->input('email') ?? ''));

            // Refresh and SSO login carry no membership_code/email; key them on their
            // credential so users behind one IP (church Wi-Fi, carrier NAT) don't share a bucket.
            foreach (['qr_code' => 'qr', 'refresh_token' => 'rt', 'access_token' => 'sso'] as $field => $tag) {
                $value = $request->input($field);
                if (is_string($value) && $value !== '') {
                    $identifier .= "|{$tag}:".hash('sha256', $value);
                }
            }

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
