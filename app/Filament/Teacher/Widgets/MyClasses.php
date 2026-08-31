<?php

namespace App\Filament\Teacher\Widgets;

use App\Models\Section;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MyClasses extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $teacher = auth()->user()?->teacher;
        $teacherId = $teacher?->getKey();

        $sectionsQuery = Section::query()->where('class_teacher_id', $teacherId);
        $sectionCount = $teacherId ? $sectionsQuery->count() : 0;
        $studentCount = $teacherId
            ? $sectionsQuery->withCount('students')->get()->sum('students_count')
            : 0;

        return [
            Stat::make('My Classes', $sectionCount)
                ->description('Sections assigned to you')
                ->descriptionIcon('heroicon-m-rectangle-group')
                ->color('primary'),
            Stat::make('My Students', $studentCount)
                ->description('Across all your sections')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('success'),
        ];
    }
}
