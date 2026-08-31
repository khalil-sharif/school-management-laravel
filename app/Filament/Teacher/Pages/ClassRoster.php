<?php

namespace App\Filament\Teacher\Pages;

use App\Models\Section;
use Filament\Pages\Page;

class ClassRoster extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Class Roster';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.teacher.pages.class-roster';

    public function getViewData(): array
    {
        $teacherId = auth()->user()?->teacher?->getKey();

        $sections = Section::query()
            ->where('class_teacher_id', $teacherId)
            ->with(['classRoom', 'students' => fn ($q) => $q->orderBy('admission_number')])
            ->get();

        return [
            'sections' => $sections,
        ];
    }
}
