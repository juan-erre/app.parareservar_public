<?php

namespace App\Enums;

enum FeeApplication: string
{
    case Ticket = 'ticket';
    case Order = 'order';
}