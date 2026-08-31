<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AttendanceToday extends BaseWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $today = today();
        $total = Attendance::whereDate('date', $today)->count();
        $present = Attendance::whereDate('date', $today)
            ->whereIn('status', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
            ->count();

        $percentage = $total > 0 ? round(($present / $total) * 100, 1) : 0;

        return [
            Stat::make("Today's Attendance", $percentage . '%')
                ->description($present . ' of ' . $total . ' present')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($percentage >= 75 ? 'success' : ($percentage >= 50 ? 'warning' : 'danger')),
        ];
    }
}
