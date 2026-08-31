<?php

namespace App\Listeners;

use App\Events\AttendanceMarked;
use App\Jobs\SendAbsenceAlert;
use App\Services\AttendanceService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * After attendance is marked, dispatch an absence alert for any student whose
 * consecutive-absence streak meets the configured threshold.
 */
class CheckAbsenceStreak implements ShouldQueue
{
    public function __construct(
        private readonly AttendanceService $attendance,
    ) {
    }

    public function handle(AttendanceMarked $event): void
    {
        $threshold = (int) config('school.attendance.absence_alert_streak', 3);

        foreach ($event->attendances as $attendance) {
            $student = $attendance->student ?? null;
            if (! $student) {
                continue;
            }

            $streak = $this->attendance->checkAbsenceStreak($student);

            if ($streak >= $threshold) {
                SendAbsenceAlert::dispatch($student, $streak);
            }
        }
    }
}
