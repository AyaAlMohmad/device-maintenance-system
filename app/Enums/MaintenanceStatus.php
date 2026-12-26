<?php

namespace App\Enums;

enum MaintenanceStatus: string
{
    use HasLabel;

    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Get the statuses of maintenances that still need work.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Scheduled, self::InProgress];
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }
}
