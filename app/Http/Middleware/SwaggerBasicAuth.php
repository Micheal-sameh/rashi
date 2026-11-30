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

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response('Too Many Attempts', 429, [
                'Retry-After' => RateLimiter::availableIn($key),
            ]);
        }

        $userOk = hash_equals((string) $validUser, (string) $user);
        $passwordOk = hash_equals((string) $validPassword, (string) $password);

        if ($validUser && $validPassword && $userOk && $passwordOk) {
            RateLimiter::clear($key);

            return $next($request);
        }

        RateLimiter::hit($key, 60);

        return response('Unauthorized', 401, [
            'WWW-Authenticate' => 'Basic realm="Swagger Documentation"',
        ]);
    }
}
