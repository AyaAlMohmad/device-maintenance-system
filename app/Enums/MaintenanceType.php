<?php

namespace App\Enums;

enum MaintenanceType: string
{
    use HasLabel;

    case Preventive = 'preventive';
    case Corrective = 'corrective';
    case Calibration = 'calibration';
}
