<?php

namespace App\Enums;

enum UserRole: string
{
    use HasLabel;

    case Admin = 'admin';
    case Supervisor = 'supervisor';
    case Technician = 'technician';
}
