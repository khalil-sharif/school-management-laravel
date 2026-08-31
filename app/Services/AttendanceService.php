<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Events\AttendanceMarked;
use App\Models\Attendance;
use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Records attendance and computes attendance analytics (streaks, percentages).
 */
class AttendanceService
{
    /**
     * Mark attendance for a whole section on a given date in a single pass.
     * Existing rows for the same student/date are updated rather than
     * duplicated, so the method is safe to re-run.
     *
     * @param  array<int, array{student_id:int, status:AttendanceStatus|string, remarks?:string|null}>  $records
     * @return array<int, Attendance>
     */
    public function bulkMark(array $records, Section $section, CarbonInterface|string $date, Teacher $teacher): array
    {
        $date = $date instanceof CarbonInterface ? $date->toDateString() : Carbon::parse($date)->toDateString();

        $saved = DB::transaction(function () use ($records, $section, $date, $teacher) {
            $rows = [];

            foreach ($records as $record) {
                $status = $record['status'] instanceof AttendanceStatus
                    ? $record['status']
                    : AttendanceStatus::from($record['status']);

                $rows[] = Attendance::updateOrCreate(
                    [
                        'student_id' => $record['student_id'],
                        'date' => $date,
                    ],
                    [
                        'section_id' => $section->getKey(),
                        'status' => $status,
                        'remarks' => $record['remarks'] ?? null,
                        'marked_by' => $teacher->getKey(),
                    ]
                );
            }

            return $rows;
        });

        AttendanceMarked::dispatch($saved, $section, Carbon::parse($date), $teacher);

        return $saved;
    }

    /**
     * Count the student's current run of consecutive "absent" days, walking
     * backwards from the most recent record.
     */
    public function checkAbsenceStreak(Student $student): int
    {
        $records = Attendance::query()
            ->where('student_id', $student->getKey())
            ->orderByDesc('date')
            ->get(['status', 'date']);

        $streak = 0;
        foreach ($records as $record) {
            if ($record->status === AttendanceStatus::Absent) {
                $streak++;
                continue;
            }
            break;
        }

        return $streak;
    }

    /**
     * Percentage of days present (present + late + excused count as attended)
     * for a specific calendar month.
     */
    public function monthlyPercentage(Student $student, int $year, int $month): float
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        return $this->percentageBetween($student, $start, $end);
    }

    /**
     * Attendance percentage across an academic year's date range.
     */
    public function yearlyPercentage(Student $student, AcademicYear $academicYear): float
    {
        $start = Carbon::parse($academicYear->start_date);
        $end = Carbon::parse($academicYear->end_date);

        return $this->percentageBetween($student, $start, $end);
    }

    private function percentageBetween(Student $student, CarbonInterface $start, CarbonInterface $end): float
    {
        $records = Attendance::query()
            ->where('student_id', $student->getKey())
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get(['status']);

        $total = $records->count();
        if ($total === 0) {
            return 0.0;
        }

        $attended = $records->filter(
            fn (Attendance $a) => $a->status !== AttendanceStatus::Absent
        )->count();

        return round(($attended / $total) * 100, 2);
    }

    /**
     * Livewire-facing adapter: resolve IDs then delegate to bulkMark().
     *
     * @param  array<int, array{student_id:int, status:mixed, remarks?:?string}>  $records
     */
    public function markBulk(int $sectionId, string $date, array $records, int $markedBy): array
    {
        $section = Section::findOrFail($sectionId);
        $teacher = Teacher::where('user_id', $markedBy)->firstOrFail();

        return $this->bulkMark($records, $section, $date, $teacher);
    }
}
