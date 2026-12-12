<?php

namespace App\Enums;

enum BookingType: string
{
    case Session = 'session';
    case SingleEvent = 'single_event';
}