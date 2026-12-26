<?php

namespace App\Enums;

enum CalibrationValidity: string
{
    use HasLabel;

    case Valid = 'valid';
    case DueSoon = 'due_soon';
    case Overdue = 'overdue';
    case Unscheduled = 'unscheduled';
}
