<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Ties a `member` sign-in to the user's session_version, which the SSO
 * revocation webhook raises. The sessions table cannot be relied on for this:
 * its user_id is filled from the `web` guard.
 */
class MemberSession
{
    private const KEY = 'member.session_version.';

    public static function record(Session $session, User $user): void
    {
        $session->put(self::KEY.$user->id, (int) $user->session_version);
    }

    /** A session with nothing noted started at version 0. */
    public static function isCurrent(Session $session, User $user): bool
    {
        return (int) $session->get(self::KEY.$user->id, 0) === (int) $user->session_version;
    }
}
