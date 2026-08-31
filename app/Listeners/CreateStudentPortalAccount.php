<?php

namespace App\Listeners;

use App\Events\StudentEnrolled;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ensures the enrolled student's linked user account has the 'student' role so
 * they can access the student portal.
 */
class CreateStudentPortalAccount implements ShouldQueue
{
    public function handle(StudentEnrolled $event): void
    {
        $user = $event->student->user ?? null;

        if ($user && method_exists($user, 'hasRole') && ! $user->hasRole('student')) {
            $user->assignRole('student');
        }
    }
}
