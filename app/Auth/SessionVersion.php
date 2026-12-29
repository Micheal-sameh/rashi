<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Ties a sign-in to the user's session_version, which revoking SSO access or
 * resetting the password raises. The sessions table cannot be relied on for
 * this: its user_id is empty or another guard's for some sessions.
 */
class SessionVersion
{
    public const GUARDS = ['web', 'member'];

    public static function record(Session $session, string $guard, User $user): void
    {
        $session->put(self::key($guard, $user), (int) $user->session_version);
    }

    /** A session with nothing noted started at version 0. */
    public static function isCurrent(Session $session, string $guard, User $user): bool
    {
        return (int) $session->get(self::key($guard, $user), 0) === (int) $user->session_version;
    }

    private static function key(string $guard, User $user): string
    {
        return "{$guard}.session_version.{$user->id}";
    }
}
