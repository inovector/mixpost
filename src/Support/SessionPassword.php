<?php

namespace Inovector\Mixpost\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Session\Session;

/**
 * Ties a session to the password the user had when signing in, so changing it ends the other sessions.
 */
class SessionPassword
{
    protected const KEY = 'mixpost_password_hash';

    public static function remember(Session $session, Authenticatable $user): void
    {
        $session->put(self::KEY, self::fingerprint($user));
    }

    public static function changed(Session $session, Authenticatable $user): bool
    {
        $stored = $session->get(self::KEY);

        // A session from before this check existed, or one that moved on to another user.
        if (! $stored || $stored['user_id'] !== $user->getAuthIdentifier()) {
            self::remember($session, $user);

            return false;
        }

        return $stored !== self::fingerprint($user);
    }

    protected static function fingerprint(Authenticatable $user): array
    {
        return [
            'user_id' => $user->getAuthIdentifier(),
            'hash' => hash('sha256', (string) $user->getAuthPassword()),
        ];
    }
}
