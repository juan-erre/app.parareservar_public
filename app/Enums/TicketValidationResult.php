<?php

namespace App\Enums;

enum TicketValidationResult: string
{
    case Valid = 'valid';
    case AlreadyUsed = 'already_used';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Expired = 'expired';
    case Invalid = 'invalid';
    case WrongSession = 'wrong_session';
}