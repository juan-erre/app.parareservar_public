<?php

namespace App\Policies;

use App\Models\TicketTransfer;
use App\Models\User;

class TicketTransferPolicy
{
    public function viewAny(User $user, TicketTransfer $transfer): bool
    {
        return $transfer->from_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, TicketTransfer $transfer): bool
    {
        return $this->isRecipient($user, $transfer)
            || $transfer->from_user_id === $user->id;
    }

    public function accept(User $user, TicketTransfer $transfer): bool
    {
        return $this->isRecipient($user, $transfer);
    }

    public function reject(User $user, TicketTransfer $transfer): bool
    {
        return $this->isRecipient($user, $transfer);
    }

    public function cancel(User $user, TicketTransfer $transfer): bool
    {
        return $transfer->from_user_id === $user->id;
    }

    private function isRecipient(
        User $user,
        TicketTransfer $transfer,
    ): bool {
        if (
            $transfer->to_user_id !== null
            && $transfer->to_user_id === $user->id
        ) {
            return true;
        }

        return $transfer->to_email !== null
            && mb_strtolower(trim($transfer->to_email))
                === mb_strtolower(trim($user->email));
    }
}