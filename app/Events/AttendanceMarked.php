<?php

namespace App\Events;

use App\Models\Section;
use App\Models\Teacher;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendanceMarked
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<int, \App\Models\Attendance>  $attendances  The attendance rows that were persisted.
     */
    public function __construct(
        public array $attendances,
        public Section $section,
        public CarbonInterface $date,
        public ?Teacher $markedBy = null,
    ) {
    }
}
