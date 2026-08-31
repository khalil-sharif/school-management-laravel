<?php

namespace App\Filament\Student\Pages;

use App\Models\Grade;
use Filament\Pages\Page;

class MyGrades extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'My Grades';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.student.pages.my-grades';

    public function getViewData(): array
    {
        $studentId = auth()->user()?->student?->getKey();

        $grades = Grade::query()
            ->where('student_id', $studentId)
            ->with(['subject', 'gradeCategory'])
            ->get();

        // Simple GPA: percentage average mapped to 4.0 scale.
        $gpa = 0.0;
        if ($grades->isNotEmpty()) {
            $percentages = $grades
                ->filter(fn ($g) => $g->max_score > 0)
                ->map(fn ($g) => ($g->score / $g->max_score) * 100);

            if ($percentages->isNotEmpty()) {
                $avgPct = $percentages->avg();
                $gpa = round(min(4.0, ($avgPct / 100) * 4.0), 2);
            }
        }

        return [
            'grades' => $grades,
            'gpa' => $gpa,
        ];
    }
}
