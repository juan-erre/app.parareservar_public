<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Issued = 'issued';
    case Used = 'used';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Expired = 'expired';
}