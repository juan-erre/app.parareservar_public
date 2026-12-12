<?php

namespace App\Enums;

enum FeeCalculationType: string
{
    case Fixed = 'fixed';
    case Percentage = 'percentage';
}