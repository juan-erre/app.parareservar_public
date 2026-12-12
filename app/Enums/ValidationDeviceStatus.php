<?php

namespace App\Enums;

enum ValidationDeviceStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Blocked = 'blocked';
}