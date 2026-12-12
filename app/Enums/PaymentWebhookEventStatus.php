<?php

namespace App\Enums;

enum PaymentWebhookEventStatus: string
{
    case Pending = 'pending';
    case Processed = 'processed';
    case Failed = 'failed';
}