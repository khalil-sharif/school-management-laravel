<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\StudentStatus;
use App\Models\Student;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TotalStudents extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $total = Student::count();
        $active = Student::where('status', StudentStatus::Active->value)->count();
        $graduated = Student::where('status', StudentStatus::Graduated->value)->count();

        return [
            Stat::make('Total Students', $total)
                ->description('All enrolled students')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('primary'),
            Stat::make('Active Students', $active)
                ->description('Currently active')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
            Stat::make('Graduated', $graduated)
                ->description('Completed studies')
                ->descriptionIcon('heroicon-m-trophy')
                ->color('info'),
        ];
    }
}
