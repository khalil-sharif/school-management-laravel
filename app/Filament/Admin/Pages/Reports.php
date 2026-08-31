<?php

namespace App\Filament\Admin\Pages;

use App\Enums\AttendanceStatus;
use App\Enums\FeeStatus;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\Grade;
use App\Models\Section;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class Reports extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 99;

    protected static string $view = 'filament.admin.pages.reports';

    /**
     * Attendance summary grouped by status.
     */
    public function getAttendanceSummary(): array
    {
        return Attendance::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();
    }

    /**
     * Grade distribution grouped by letter grade.
     */
    public function getGradeDistribution(): array
    {
        return Grade::query()
            ->select('grade_letter', DB::raw('count(*) as total'))
            ->whereNotNull('grade_letter')
            ->groupBy('grade_letter')
            ->orderBy('grade_letter')
            ->pluck('total', 'grade_letter')
            ->toArray();
    }

    /**
     * Fee collection summary grouped by status.
     */
    public function getFeeCollection(): array
    {
        return Fee::query()
            ->select('status', DB::raw('sum(amount) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();
    }

    /**
     * Class rankings: average grade score per section.
     */
    public function getClassRankings(): array
    {
        return Section::query()
            ->withCount('students')
            ->get()
            ->map(function (Section $section) {
                $avg = Grade::query()
                    ->whereHas('student.enrollments', fn ($q) => $q->where('section_id', $section->getKey()))
                    ->avg('score');

                return [
                    'section' => $section->name,
                    'students' => $section->students_count,
                    'average' => $avg ? round($avg, 2) : 0,
                ];
            })
            ->sortByDesc('average')
            ->values()
            ->toArray();
    }

    public function getViewData(): array
    {
        return [
            'attendanceSummary' => $this->getAttendanceSummary(),
            'gradeDistribution' => $this->getGradeDistribution(),
            'feeCollection' => $this->getFeeCollection(),
            'classRankings' => $this->getClassRankings(),
            'attendanceStatuses' => AttendanceStatus::cases(),
            'feeStatuses' => FeeStatus::cases(),
        ];
    }
}
