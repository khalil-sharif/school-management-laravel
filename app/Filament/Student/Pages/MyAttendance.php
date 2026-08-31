<?php

namespace App\Filament\Student\Pages;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Filament\Pages\Page;

class MyAttendance extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'My Attendance';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.student.pages.my-attendance';

    public function getViewData(): array
    {
        $studentId = auth()->user()?->student?->getKey();

        $records = Attendance::query()
            ->where('student_id', $studentId)
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->get()
            ->keyBy(fn ($r) => \Illuminate\Support\Carbon::parse($r->date)->toDateString());

        return [
            'records' => $records,
            'month' => now(),
        ];
    }
}
