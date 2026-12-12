<?php

namespace App\Enums;

enum SessionSeatStatus: string
{
    case Available = 'available';
    case Blocked = 'blocked';
    case Reserved = 'reserved';
    case Sold = 'sold';
}