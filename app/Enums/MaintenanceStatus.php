<?php

namespace App\Enums;

enum MaintenanceStatus: string
{
    use HasLabel;

    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
