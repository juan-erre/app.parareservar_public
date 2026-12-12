<?php

namespace App\Enums;

enum FeeKind: string
{
    case ManagementFee = 'management_fee';
    case OtherFee = 'other_fee';
    case Donation = 'donation';
}