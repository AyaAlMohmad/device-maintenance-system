<?php

namespace App\Enums;

enum MaintenanceCategory: string
{
    use HasLabel;

    case Inspection = 'inspection';
    case Cleaning = 'cleaning';
    case PerformanceTest = 'performance_test';
}
