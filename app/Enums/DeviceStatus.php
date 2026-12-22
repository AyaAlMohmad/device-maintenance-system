<?php

namespace App\Enums;

enum DeviceStatus: string
{
    use HasLabel;

    case Working = 'working';
    case Faulty = 'faulty';
    case UnderMaintenance = 'under_maintenance';
    case OutOfService = 'out_of_service';
}
