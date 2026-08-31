<?php

namespace App\Jobs;

use App\Models\AcademicYear;
use App\Models\Section;
use App\Services\ReportCardService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * Generates and stores report-card PDFs for every student in a section.
 */
class GenerateReportCards implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 600;

    public function __construct(
        public Section $section,
        public AcademicYear $academicYear,
        public string $disk = 'local',
    ) {
    }

    public function handle(ReportCardService $reportCards): void
    {
        $results = $reportCards->batchGenerate($this->section, $this->academicYear);

        foreach ($results as $result) {
            $path = sprintf(
                'report-cards/%d/section-%d/student-%d.pdf',
                $this->academicYear->getKey(),
                $this->section->getKey(),
                $result['student_id']
            );

            Storage::disk($this->disk)->put($path, $result['pdf']->output());
        }
    }
}
