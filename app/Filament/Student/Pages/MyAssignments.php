<?php

namespace App\Filament\Student\Pages;

use App\Enums\ExamStatus;
use App\Models\Exam;
use Filament\Pages\Page;

class MyAssignments extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'My Assignments';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.student.pages.my-assignments';

    public function getViewData(): array
    {
        // Upcoming exams / assessments the student needs to prepare for.
        $upcoming = Exam::query()
            ->whereIn('status', [ExamStatus::Scheduled->value, ExamStatus::InProgress->value])
            ->whereDate('exam_date', '>=', today())
            ->with('subject')
            ->orderBy('exam_date')
            ->get();

        return [
            'upcoming' => $upcoming,
        ];
    }
}
