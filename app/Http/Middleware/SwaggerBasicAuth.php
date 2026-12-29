<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class SwaggerBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->getUser();
        $password = $request->getPassword();

        $validUser = config('l5-swagger-auth.username');
        $validPassword = config('l5-swagger-auth.password');

        $key = 'swagger-auth:'.$request->ip();

        $failures = $key.':failures';

        // The second count is taken before the check, to bound requests sent together.
        // It is above 5 because one page load fetches several files at once.
        if (RateLimiter::tooManyAttempts($failures, 5) || RateLimiter::hit($key, 60) > 20) {
            return response('Too Many Attempts', 429, [
                'Retry-After' => max(RateLimiter::availableIn($key), RateLimiter::availableIn($failures)),
            ]);
        }

        $userOk = hash_equals((string) $validUser, (string) $user);
        $passwordOk = hash_equals((string) $validPassword, (string) $password);

        if ($validUser && $validPassword && $userOk && $passwordOk) {
            RateLimiter::clear($key);
            RateLimiter::clear($failures);

            return $next($request);
        }

        RateLimiter::hit($failures, 60);

        return response('Unauthorized', 401, [
            'WWW-Authenticate' => 'Basic realm="Swagger Documentation"',
        ]);
    }
}
