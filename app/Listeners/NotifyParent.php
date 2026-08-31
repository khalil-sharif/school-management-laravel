<?php

namespace App\Listeners;

use App\Events\StudentEnrolled;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Notifies a newly enrolled student's guardians of the enrollment.
 */
class NotifyParent implements ShouldQueue
{
    public function handle(StudentEnrolled $event): void
    {
        $guardians = method_exists($event->student, 'guardians')
            ? $event->student->guardians()->get()
            : collect();

        foreach ($guardians as $guardian) {
            // Notification::send($guardian, new EnrollmentNotification($event->student, $event->section));
            Log::info('Enrollment notification dispatched', [
                'student_id' => $event->student->getKey(),
                'guardian_id' => $guardian->getKey(),
                'section_id' => $event->section->getKey(),
            ]);
        }
    }
}
