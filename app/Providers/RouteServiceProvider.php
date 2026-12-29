<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/admin/competitions';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            // Key on the one field this route authenticates with. Reading any other field would
            // let a caller add a random value to get a fresh bucket on every request.
            // Refresh and SSO login are keyed on their credential so users behind one IP
            // (church Wi-Fi, carrier NAT) don't share a bucket.
            $field = match (true) {
                $request->is('api/auth/refresh', 'api/v1/auth/refresh') => 'refresh_token',
                $request->is('api/auth/sso/login', 'api/v1/auth/sso/login') => 'access_token',
                $request->is('admin/auth/login') => 'membership_code',
                default => 'email',
            };

            $value = $request->input($field);
            $value = is_string($value) ? $value : '';
            $identifier = $request->is('api/*') ? hash('sha256', $value) : strtolower($value);

            // The database matches other spellings of a code too, so count per account.
            // Accents, full-width letters and invisible characters all fold away.
            if ($field === 'membership_code') {
                $identifier = preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii($value)));
            }

            // The caller chooses the identifier, so also cap each IP.
            [$scope, $perIp] = $request->is('api/*') ? ['api', 60] : ['web', 20];

            return [
                Limit::perMinute(5)->by($field.'|'.$identifier.'|'.$request->ip()),
                Limit::perMinute($perIp)->by('ip|'.$scope.'|'.$request->ip()),
            ];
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
