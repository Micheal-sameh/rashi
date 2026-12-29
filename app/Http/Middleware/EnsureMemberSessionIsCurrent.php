<?php

namespace App\Http\Middleware;

use App\Auth\MemberSession;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberSessionIsCurrent
{
    /**
     * Signs out a member whose access was revoked after they signed in.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // The web app holds several accounts, so WebAppController checks this
        // itself and moves on to the next account instead.
        if (! $request->routeIs('webapp', 'webapp.*')) {
            $member = Auth::guard('member');

            $user = $member->user();

            if ($user instanceof User && ! MemberSession::isCurrent($request->session(), $user)) {
                $member->logoutCurrentDevice();
            }
        }

        return $next($request);
    }
}
