<?php

namespace App\Filament\Student\Pages;

use App\Models\TimetableSlot;
use Filament\Pages\Page;

class MyTimetable extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationLabel = 'My Timetable';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.student.pages.my-timetable';

    public function getViewData(): array
    {
        $student = auth()->user()?->student;
        $sectionId = $student?->currentEnrollment()?->section_id;

        $slots = TimetableSlot::query()
            ->whereHas('timetable', fn ($q) => $q->where('section_id', $sectionId)->where('is_active', true))
            ->with(['period', 'subject', 'teacher'])
            ->get()
            ->groupBy('day_of_week');

        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

        return [
            'slots' => $slots,
            'days' => $days,
        ];
    }
}
