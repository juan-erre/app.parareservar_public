<?php

namespace App\Enums;

enum PreEntityStatus: string
{
    case Pending = 'pending';
    case NeedsInformation = 'needs_information';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
