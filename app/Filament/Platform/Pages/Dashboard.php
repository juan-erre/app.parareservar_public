<?php

namespace App\Filament\Platform\Pages;

use App\Filament\Platform\Widgets\DashboardStatsOverview;
use Filament\Pages\Dashboard as BaseDashboard;

// Controla la vista del dashboard
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-chart-bar-square';

    public static function canAccess(): bool
    {
        return auth()->user()?->is_platform_admin === true;
    }

    public function getHeaderWidgets(): array
    {
        return [
            DashboardStatsOverview::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}