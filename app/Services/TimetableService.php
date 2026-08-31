<?php

namespace App\Services;

use App\Exceptions\TimetableConflictException;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\TimetableSlot;
use Illuminate\Support\Facades\DB;

/**
 * Builds timetables while enforcing scheduling constraints.
 */
class TimetableService
{
    /**
     * Assign a subject/teacher to a period on a given day within a section's
     * timetable, after validating every scheduling constraint.
     *
     * @throws TimetableConflictException
     */
    public function assignSlotFor(
        Timetable $timetable,
        Subject $subject,
        Teacher $teacher,
        string $day,
        Period $period,
        ?string $room = null,
    ): TimetableSlot {
        return DB::transaction(function () use ($timetable, $subject, $teacher, $day, $period, $room) {
            $this->assertNotBreakPeriod($period);
            $this->assertSectionFree($timetable, $day, $period);
            $this->assertTeacherFree($teacher, $day, $period, $timetable);
            if ($room !== null) {
                $this->assertRoomFree($room, $day, $period, $timetable);
            }
            $this->assertConsecutiveLimit($timetable, $subject, $day, $period);

            return TimetableSlot::create([
                'timetable_id' => $timetable->getKey(),
                'subject_id' => $subject->getKey(),
                'teacher_id' => $teacher->getKey(),
                'period_id' => $period->getKey(),
                'day_of_week' => $day,
                'room' => $room,
            ]);
        });
    }

    private function assertNotBreakPeriod(Period $period): void
    {
        if ((bool) ($period->is_break ?? false)) {
            throw TimetableConflictException::breakPeriod($period->getKey());
        }
    }

    private function assertSectionFree(Timetable $timetable, string $day, Period $period): void
    {
        $taken = TimetableSlot::query()
            ->where('timetable_id', $timetable->getKey())
            ->where('day_of_week', $day)
            ->where('period_id', $period->getKey())
            ->exists();

        if ($taken) {
            throw TimetableConflictException::sectionDoubleBooked(
                (int) $timetable->section_id,
                $day,
                $period->getKey()
            );
        }
    }

    private function assertTeacherFree(Teacher $teacher, string $day, Period $period, Timetable $timetable): void
    {
        $clash = TimetableSlot::query()
            ->where('teacher_id', $teacher->getKey())
            ->where('day_of_week', $day)
            ->where('period_id', $period->getKey())
            ->where('timetable_id', '!=', $timetable->getKey())
            ->exists();

        if ($clash) {
            throw TimetableConflictException::teacherDoubleBooked($teacher->getKey(), $day, $period->getKey());
        }
    }

    private function assertRoomFree(string $room, string $day, Period $period, Timetable $timetable): void
    {
        $clash = TimetableSlot::query()
            ->where('room', $room)
            ->where('day_of_week', $day)
            ->where('period_id', $period->getKey())
            ->where('timetable_id', '!=', $timetable->getKey())
            ->exists();

        if ($clash) {
            throw TimetableConflictException::roomDoubleBooked($room, $day, $period->getKey());
        }
    }

    /**
     * Enforce the maximum number of back-to-back periods of the same subject on
     * a single day, based on period ordering.
     */
    private function assertConsecutiveLimit(Timetable $timetable, Subject $subject, string $day, Period $period): void
    {
        $limit = (int) config('school.timetable.max_consecutive_same_subject', 2);

        // Ordered list of the day's periods for this subject, plus the candidate.
        $periods = Period::query()->orderBy('order')->get(['id', 'order'])->keyBy('id');
        $candidateOrder = (int) ($period->order ?? $periods->get($period->getKey())->order ?? 0);

        $sameSubjectOrders = TimetableSlot::query()
            ->where('timetable_id', $timetable->getKey())
            ->where('day_of_week', $day)
            ->where('subject_id', $subject->getKey())
            ->pluck('period_id')
            ->map(fn ($id) => (int) ($periods->get($id)->order ?? 0))
            ->push($candidateOrder)
            ->unique()
            ->sort()
            ->values();

        // Find the longest consecutive run of period orders.
        $run = 1;
        $maxRun = 1;
        for ($i = 1; $i < $sameSubjectOrders->count(); $i++) {
            if ($sameSubjectOrders[$i] === $sameSubjectOrders[$i - 1] + 1) {
                $run++;
                $maxRun = max($maxRun, $run);
            } else {
                $run = 1;
            }
        }

        if ($maxRun > $limit) {
            throw TimetableConflictException::consecutiveLimitReached($subject->getKey(), $limit);
        }
    }

    /**
     * Livewire-facing adapter: resolve the section's active timetable and the
     * referenced models, then delegate to assignSlotFor().
     */
    public function assignSlot(
        int $sectionId,
        string $day,
        int $periodId,
        int $subjectId,
        int $teacherId,
        ?string $room = null,
    ): TimetableSlot {
        $timetable = $this->activeTimetable($sectionId);

        return $this->assignSlotFor(
            $timetable,
            Subject::findOrFail($subjectId),
            Teacher::findOrFail($teacherId),
            $day,
            Period::findOrFail($periodId),
            $room,
        );
    }

    /**
     * Remove the slot at the given day/period for a section's active timetable.
     */
    public function clearSlot(int $sectionId, string $day, int $periodId): void
    {
        $timetable = $this->activeTimetable($sectionId);

        TimetableSlot::query()
            ->where('timetable_id', $timetable->getKey())
            ->where('day_of_week', $day)
            ->where('period_id', $periodId)
            ->delete();
    }

    private function activeTimetable(int $sectionId): Timetable
    {
        return Timetable::firstOrCreate(
            ['section_id' => $sectionId, 'is_active' => true],
            ['academic_year_id' => AcademicYear::where('is_current', true)->value('id')],
        );
    }
}
