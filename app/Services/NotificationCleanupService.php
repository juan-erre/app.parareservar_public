<?php

namespace App\Services;

use App\Filament\Platform\Resources\Notifications\NotificationResource;

class NotificationCleanupService
{
    public function deleteExpiredReadNotifications(): int
    {
        return NotificationResource::getEloquentQuery()
            ->whereNotNull('read_at')
            ->where('read_at', '<=', now()->subDays(90))
            ->delete();
    }
}
