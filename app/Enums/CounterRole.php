<?php

namespace App\Enums;

/**
 * A user's privilege level at one counter.
 *
 * Stored on the counter_users pivot rather than on the user, so the same person
 * can administer one counter and merely staff another.
 */
enum CounterRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Staff => 'Staff',
        };
    }

    /** Whether this role may manage other people's access to the counter. */
    public function canManageUsers(): bool
    {
        return $this === self::Admin;
    }
}
