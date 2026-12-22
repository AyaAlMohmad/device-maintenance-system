<?php

namespace App\Enums;

enum CalibrationResult: string
{
    use HasLabel;

    case Passed = 'passed';
    case Adjusted = 'adjusted';
    case Failed = 'failed';
}
