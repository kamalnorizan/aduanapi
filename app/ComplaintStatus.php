<?php

namespace App;

enum ComplaintStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';

    /**
     * Get the label shown to admins for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::New => 'Baharu',
            self::InProgress => 'Dalam Proses',
            self::Resolved => 'Selesai',
        };
    }

    /**
     * Get the Bootstrap badge classes used to display the status.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::New => 'text-bg-primary',
            self::InProgress => 'text-bg-warning',
            self::Resolved => 'text-bg-success',
        };
    }
}
