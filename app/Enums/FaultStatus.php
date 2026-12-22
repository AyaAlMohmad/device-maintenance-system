<?php

namespace App\Enums;

enum FaultStatus: string
{
    use HasLabel;

    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Unrepairable = 'unrepairable';

    /**
     * Get the statuses of faults that still need work.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::InProgress];
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }
}
