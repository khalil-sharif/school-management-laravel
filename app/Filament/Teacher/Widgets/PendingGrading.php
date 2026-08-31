<?php

namespace App\Filament\Teacher\Widgets;

use App\Enums\ExamStatus;
use App\Models\Exam;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PendingGrading extends BaseWidget
{
    protected static ?int $sort = 3;

    protected function getStats(): array
    {
        // Exams that are completed but whose results have not yet been published.
        $pendingExams = Exam::query()
            ->where('status', ExamStatus::Completed->value)
            ->count();

        return [
            Stat::make('Pending Grading', $pendingExams)
                ->description('Completed exams awaiting results')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingExams > 0 ? 'warning' : 'success'),
        ];
    }
}
