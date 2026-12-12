<?php

namespace App\Enums;

enum ActivitySessionStatus: string
{
    case Inactive = 'inactive';
    case Scheduled = 'scheduled';
    case Open = 'open';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
    case Finished = 'finished';
    case Archived = 'archived';
}