<?php

namespace App\Enums;

enum FaultReportType: string
{
    use HasLabel;

    case Breakdown = 'breakdown';
    case InspectionNeeded = 'inspection_needed';
    case ReplacementNeeded = 'replacement_needed';
}
