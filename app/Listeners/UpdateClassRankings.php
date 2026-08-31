<?php

namespace App\Listeners;

use App\Events\GradePublished;
use App\Jobs\CalculateClassRanks;
use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Recalculates class rankings for the affected section/subject/year whenever a
 * grade is published.
 */
class UpdateClassRankings implements ShouldQueue
{
    public function handle(GradePublished $event): void
    {
        $grade = $event->grade;
        $student = $grade->student ?? null;

        if (! $student || ! $student->section_id) {
            return;
        }

        $section = Section::query()->find($student->section_id);
        $subject = Subject::query()->find($grade->subject_id);
        $academicYear = AcademicYear::query()->find($grade->academic_year_id);

        if ($section && $subject && $academicYear) {
            CalculateClassRanks::dispatch($section, $subject, $academicYear);
        }
    }
}
