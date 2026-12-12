<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('reservations:expire', function (): void {
    $reservationService = app(ReservationService::class);

    $expiredCount = 0;

    Reservation::query()
        ->where('status', ReservationStatus::Pending->value)
        ->where('expires_at', '<=', now())
        ->orderBy('id')
        ->chunkById(100, function ($reservations) use (
            $reservationService,
            &$expiredCount,
        ): void {
            foreach ($reservations as $reservation) {
                if ($reservationService->expire($reservation)) {
                    $expiredCount++;
                }
            }
        });

    $this->info("Expired reservations: {$expiredCount}");
})->purpose('Expire reservations and eligible pending orders');

Schedule::command('reservations:expire')
    ->everyMinute()
    ->withoutOverlapping();