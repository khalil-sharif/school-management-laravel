<?php

namespace App\Filament\Parent\Pages;

use App\Enums\AttendanceStatus;
use App\Enums\FeeStatus;
use App\Models\Student;
use Filament\Pages\Page;

class ChildrenOverview extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'My Children';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.parent.pages.children-overview';

    public function getViewData(): array
    {
        $guardianId = auth()->user()?->guardian?->getKey();

        $children = Student::query()
            ->where('guardian_id', $guardianId)
            ->with([
                'section',
                'grades.subject',
                'fees.feeType',
            ])
            ->get()
            ->map(function (Student $student) {
                $attendance = $student->attendances()
                    ->whereMonth('date', now()->month)
                    ->whereYear('date', now()->year)
                    ->get();

                $present = $attendance->filter(
                    fn ($a) => in_array(optional($a->status)->value ?? $a->status, [
                        AttendanceStatus::Present->value,
                        AttendanceStatus::Late->value,
                    ])
                )->count();

                $attendanceRate = $attendance->count() > 0
                    ? round(($present / $attendance->count()) * 100, 1)
                    : null;

                $outstanding = $student->fees
                    ->filter(fn ($f) => (optional($f->status)->value ?? $f->status) !== FeeStatus::Paid->value)
                    ->sum('amount');

                return [
                    'student' => $student,
                    'attendanceRate' => $attendanceRate,
                    'attendanceCount' => $attendance->count(),
                    'outstanding' => $outstanding,
                ];
            });

        return [
            'children' => $children,
        ];
    }
}
