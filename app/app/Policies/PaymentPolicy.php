<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function create(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    public function view(User $user, Payment $payment): bool
    {
        return $payment->order->user_id === $user->id;
    }
}