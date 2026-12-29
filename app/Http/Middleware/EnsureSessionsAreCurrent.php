<?php

namespace App\Http\Middleware;

use App\Auth\SessionVersion;
use App\Models\User;
use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionsAreCurrent
{
    /**
     * Signs out whoever had their sessions ended after they signed in.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach (SessionVersion::GUARDS as $name) {
            // The web app holds several member accounts, so WebAppController
            // checks this itself and moves on to the next account instead.
            if ($name === 'member' && $request->routeIs('webapp', 'webapp.*')) {
                continue;
            }

            $guard = Auth::guard($name);
            $user = $guard->user();

            if ($user instanceof User && ! SessionVersion::isCurrent($request->session(), $name, $user)) {
                // Every guard in the list is a session guard.
                /** @var SessionGuard $guard */
                $guard->logoutCurrentDevice();
            }
        }

        return $next($request);
    }
}
