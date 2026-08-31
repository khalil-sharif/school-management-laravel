<?php

namespace App\Listeners;

use App\Events\StudentEnrolled;
use App\Services\FeeService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Generates the default fee schedule for a newly enrolled student.
 */
class AssignDefaultFees implements ShouldQueue
{
    public function __construct(
        private readonly FeeService $fees,
    ) {
    }

    public function handle(StudentEnrolled $event): void
    {
        $this->fees->generateFeesForStudent($event->student, $event->academicYear);
    }
}
