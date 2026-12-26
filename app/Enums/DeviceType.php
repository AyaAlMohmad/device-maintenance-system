<?php

namespace App\Enums;

enum DeviceType: string
{
    use HasLabel;

    case Computer = 'computer';
    case Laptop = 'laptop';
    case Printer = 'printer';
    case Projector = 'projector';
    case Network = 'network';
    case Measurement = 'measurement';
    case Other = 'other';
}
