<?php

namespace App\Events;

use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentEnrolled
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Student $student,
        public Section $section,
        public AcademicYear $academicYear,
    ) {
    }
}
