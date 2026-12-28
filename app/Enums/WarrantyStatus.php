<?php

namespace App\Enums;

enum WarrantyStatus: string
{
    use HasLabel;

    case Valid = 'valid';
    case Expiring = 'expiring';
    case Expired = 'expired';
}
