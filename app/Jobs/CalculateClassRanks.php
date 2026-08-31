<?php

namespace App\Jobs;

use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Subject;
use App\Services\GradeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes and persists class ranks for a section/subject/year. Persists to
 * a "class_ranks" table when present, otherwise onto matching grade rows.
 */
class CalculateClassRanks implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Section $section,
        public Subject $subject,
        public AcademicYear $academicYear,
    ) {
    }

    public function handle(GradeService $grades): void
    {
        $ranking = $grades->calculateClassRank($this->section, $this->subject, $this->academicYear);

        DB::transaction(function () use ($ranking) {
            foreach ($ranking as $row) {
                DB::table('grades')
                    ->where('student_id', $row['student_id'])
                    ->where('subject_id', $this->subject->getKey())
                    ->where('academic_year_id', $this->academicYear->getKey())
                    ->update(['class_rank' => $row['rank']]);
            }
        });
    }
}
