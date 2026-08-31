<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

/**
 * Aggregates academic data into report cards and renders them to PDF.
 */
class ReportCardService
{
    public function __construct(
        private readonly GradeService $grades,
        private readonly AttendanceService $attendance,
    ) {
    }

    /**
     * Build a structured report card: per-subject category-weighted percentages
     * and letter grades, overall GPA, attendance summary and class rank.
     *
     * @return array<string, mixed>
     */
    public function buildReportCard(Student $student, AcademicYear $academicYear): array
    {
        $subjectIds = Grade::query()
            ->where('student_id', $student->getKey())
            ->where('academic_year_id', $academicYear->getKey())
            ->distinct()
            ->pluck('subject_id');

        $subjects = Subject::query()->whereIn('id', $subjectIds)->get();

        $subjectRows = $subjects->map(function (Subject $subject) use ($student, $academicYear) {
            $percentage = $this->grades->applyCategoryWeights($student, $subject, $academicYear);

            $rank = null;
            if ($student->section_id) {
                $section = Section::query()->find($student->section_id);
                if ($section) {
                    $ranking = $this->grades->calculateClassRank($section, $subject, $academicYear);
                    $rank = $ranking->firstWhere('student_id', $student->getKey())['rank'] ?? null;
                }
            }

            return [
                'subject_id' => $subject->getKey(),
                'subject' => $subject->name ?? ('Subject #' . $subject->getKey()),
                'credit_hours' => (float) ($subject->credit_hours ?? 1),
                'percentage' => $percentage,
                'letter_grade' => $this->grades->mapLetterGrade($percentage),
                'grade_points' => $this->grades->gradePoints($percentage),
                'rank' => $rank,
            ];
        })->values();

        $overallPercentage = $subjectRows->isNotEmpty()
            ? round($subjectRows->avg('percentage'), 2)
            : 0.0;

        return [
            'student' => [
                'id' => $student->getKey(),
                'name' => $student->name ?? ($student->user->name ?? ('Student #' . $student->getKey())),
                'roll_number' => $student->roll_number ?? null,
                'section_id' => $student->section_id ?? null,
            ],
            'academic_year' => [
                'id' => $academicYear->getKey(),
                'name' => $academicYear->name ?? null,
            ],
            'subjects' => $subjectRows->all(),
            'overall_percentage' => $overallPercentage,
            'overall_letter' => $this->grades->mapLetterGrade($overallPercentage),
            'gpa' => $this->grades->calculateGpa($student, $academicYear),
            'attendance_percentage' => $this->attendance->yearlyPercentage($student, $academicYear),
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * Render the report card to a PDF instance (barryvdh/laravel-dompdf).
     * Uses the "reports.report-card" view if present; falls back to an inline
     * HTML template so the service is self-contained.
     */
    public function generatePdf(Student $student, AcademicYear $academicYear)
    {
        $data = $this->buildReportCard($student, $academicYear);

        if (view()->exists('reports.report-card')) {
            return Pdf::loadView('reports.report-card', ['report' => $data]);
        }

        return Pdf::loadHtml($this->renderFallbackHtml($data));
    }

    /**
     * Generate report card PDFs for every active student in a section.
     *
     * @return Collection<int, array{student_id:int, pdf:\Barryvdh\DomPDF\PDF}>
     */
    public function batchGenerate(Section $section, AcademicYear $academicYear): Collection
    {
        return $section->students()->get()->map(function (Student $student) use ($academicYear) {
            return [
                'student_id' => $student->getKey(),
                'pdf' => $this->generatePdf($student, $academicYear),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderFallbackHtml(array $data): string
    {
        $rows = '';
        foreach ($data['subjects'] as $subject) {
            $rank = $subject['rank'] ?? '-';
            $rows .= "<tr>
                <td>{$subject['subject']}</td>
                <td style=\"text-align:center\">{$subject['credit_hours']}</td>
                <td style=\"text-align:center\">{$subject['percentage']}%</td>
                <td style=\"text-align:center\">{$subject['letter_grade']}</td>
                <td style=\"text-align:center\">{$rank}</td>
            </tr>";
        }

        return "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><style>
            body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#222}
            h1{font-size:18px;margin-bottom:2px}
            table{width:100%;border-collapse:collapse;margin-top:12px}
            th,td{border:1px solid #999;padding:6px}
            th{background:#f0f0f0;text-align:left}
            .summary{margin-top:16px}
            .summary div{margin:2px 0}
            </style></head><body>
            <h1>Report Card</h1>
            <div><strong>Student:</strong> {$data['student']['name']} (Roll: {$data['student']['roll_number']})</div>
            <div><strong>Academic Year:</strong> {$data['academic_year']['name']}</div>
            <table>
                <thead><tr><th>Subject</th><th>Credits</th><th>Percentage</th><th>Grade</th><th>Rank</th></tr></thead>
                <tbody>{$rows}</tbody>
            </table>
            <div class=\"summary\">
                <div><strong>Overall Percentage:</strong> {$data['overall_percentage']}% ({$data['overall_letter']})</div>
                <div><strong>GPA:</strong> {$data['gpa']}</div>
                <div><strong>Attendance:</strong> {$data['attendance_percentage']}%</div>
                <div><strong>Generated:</strong> {$data['generated_at']}</div>
            </div>
            </body></html>";
    }

    /**
     * Livewire-facing adapter returning the structured report card by IDs.
     *
     * @return array<string, mixed>
     */
    public function build(int $studentId, int $academicYearId): array
    {
        return $this->buildReportCard(
            Student::findOrFail($studentId),
            AcademicYear::findOrFail($academicYearId),
        );
    }

    /**
     * Livewire-facing adapter returning a dompdf instance by IDs.
     */
    public function toPdf(int $studentId, int $academicYearId, ?string $remarks = null)
    {
        $student = Student::findOrFail($studentId);
        $academicYear = AcademicYear::findOrFail($academicYearId);
        $data = $this->buildReportCard($student, $academicYear);

        if ($remarks !== null) {
            $data['remarks'] = $remarks;
        }

        if (view()->exists('reports.report-card')) {
            return Pdf::loadView('reports.report-card', ['report' => $data]);
        }

        return Pdf::loadHtml($this->renderFallbackHtml($data));
    }
}
