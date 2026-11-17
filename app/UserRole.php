<?php

namespace App;

enum UserRole: string
{
    case Admin = 'admin';
    case User = 'user';

    /**
     * Get the label shown to admins for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::User => 'Pengguna',
        };
    }
}
