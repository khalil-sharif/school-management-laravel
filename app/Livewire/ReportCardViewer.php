<?php

namespace App\Livewire;

use App\Models\AcademicYear;
use App\Models\Student;
use App\Services\ReportCardService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCardViewer extends Component
{
    public ?int $studentId = null;

    public ?int $academicYearId = null;

    public string $remarks = '';

    public function mount(?int $studentId = null): void
    {
        $this->studentId = $studentId;
        $this->academicYearId = AcademicYear::where('is_current', true)->value('id');
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Student>
     */
    #[Computed]
    public function students()
    {
        return Student::orderBy('first_name')->limit(500)->get();
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\AcademicYear>
     */
    #[Computed]
    public function academicYears()
    {
        return AcademicYear::orderByDesc('start_date')->get();
    }

    /**
     * Aggregated report-card data assembled by ReportCardService.
     */
    #[Computed]
    public function report(): ?array
    {
        if (! $this->studentId || ! $this->academicYearId) {
            return null;
        }

        return app(ReportCardService::class)->build(
            studentId: $this->studentId,
            academicYearId: $this->academicYearId,
        );
    }

    public function updatedStudentId(): void
    {
        unset($this->report);
    }

    public function updatedAcademicYearId(): void
    {
        unset($this->report);
    }

    /**
     * Stream a PDF of the report card via ReportCardService.
     */
    public function exportPdf(ReportCardService $service): StreamedResponse
    {
        $student = Student::findOrFail($this->studentId);
        $filename = 'report-card-'.$student->admission_number.'.pdf';

        $pdf = $service->toPdf(
            studentId: $this->studentId,
            academicYearId: $this->academicYearId,
            remarks: $this->remarks,
        );

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function render(): View
    {
        return view('livewire.report-card-viewer');
    }
}
