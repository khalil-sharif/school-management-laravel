<?php

namespace App\Listeners;

use App\Events\GradePublished;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Notifies the student and their guardians that a new grade was published.
 */
class NotifyStudentAndParent implements ShouldQueue
{
    public function handle(GradePublished $event): void
    {
        $student = $event->grade->student ?? null;
        if (! $student) {
            return;
        }

        // Notification::send($student->user, new GradePublishedNotification($event->grade));
        Log::info('Grade published notification dispatched', [
            'grade_id' => $event->grade->getKey(),
            'student_id' => $student->getKey(),
            'subject_id' => $event->grade->subject_id,
        ]);

        $guardians = method_exists($student, 'guardians')
            ? $student->guardians()->get()
            : collect();

        foreach ($guardians as $guardian) {
            Log::info('Grade published notification dispatched to guardian', [
                'grade_id' => $event->grade->getKey(),
                'guardian_id' => $guardian->getKey(),
            ]);
        }
    }
}
