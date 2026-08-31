<?php

namespace App\Livewire;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Section;
use App\Services\AttendanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

class AttendanceBulkMarker extends Component
{
    #[Validate('required|exists:sections,id')]
    public ?int $sectionId = null;

    #[Validate('required|date')]
    public string $date = '';

    /**
     * Map of student id => attendance status value.
     *
     * @var array<int, string>
     */
    public array $statuses = [];

    /**
     * Map of student id => optional remark.
     *
     * @var array<int, string>
     */
    public array $remarks = [];

    public function mount(): void
    {
        $this->date = now()->toDateString();
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Section>
     */
    #[Computed]
    public function sections()
    {
        return Section::query()
            ->with('classRoom')
            ->orderBy('class_room_id')
            ->orderBy('name')
            ->get();
    }

    /**
     * Students enrolled in the selected section (with photo/name/roll).
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\Student>
     */
    #[Computed]
    public function students()
    {
        if (! $this->sectionId) {
            return collect();
        }

        return Section::find($this->sectionId)
            ?->enrollments()
            ->where('status', \App\Enums\EnrollmentStatus::Active)
            ->with('student.user')
            ->orderBy('roll_number')
            ->get()
            ->map(fn ($enrollment) => tap($enrollment->student, function ($student) use ($enrollment) {
                $student->roll_number = $enrollment->roll_number;
            })) ?? collect();
    }

    /**
     * True when attendance has already been recorded for this section/date.
     */
    #[Computed]
    public function alreadyMarked(): bool
    {
        if (! $this->sectionId || ! $this->date) {
            return false;
        }

        return Attendance::query()
            ->where('section_id', $this->sectionId)
            ->whereDate('date', $this->date)
            ->exists();
    }

    public function updatedSectionId(): void
    {
        $this->loadExisting();
    }

    public function updatedDate(): void
    {
        $this->loadExisting();
    }

    /**
     * Pre-fill the grid from any existing records for section + date.
     */
    public function loadExisting(): void
    {
        $this->statuses = [];
        $this->remarks = [];

        if (! $this->sectionId || ! $this->date) {
            return;
        }

        Attendance::query()
            ->where('section_id', $this->sectionId)
            ->whereDate('date', $this->date)
            ->get()
            ->each(function (Attendance $record) {
                $this->statuses[$record->student_id] = $record->status->value;
                $this->remarks[$record->student_id] = $record->remarks ?? '';
            });
    }

    public function setStatus(int $studentId, string $status): void
    {
        $this->statuses[$studentId] = $status;
    }

    public function markAllPresent(): void
    {
        foreach ($this->students() as $student) {
            $this->statuses[$student->id] = AttendanceStatus::Present->value;
        }
    }

    public function save(AttendanceService $service): void
    {
        $this->validate();

        $records = collect($this->statuses)
            ->filter(fn ($status) => in_array($status, array_column(AttendanceStatus::cases(), 'value'), true))
            ->map(fn ($status, $studentId) => [
                'student_id' => (int) $studentId,
                'status' => AttendanceStatus::from($status),
                'remarks' => $this->remarks[$studentId] ?? null,
            ])
            ->values()
            ->all();

        if (empty($records)) {
            $this->dispatch('notify', type: 'error', message: 'Mark at least one student before saving.');

            return;
        }

        // AttendanceService is responsible for the duplicate-marking guard
        // (updateOrCreate on section + student + date).
        $service->markBulk(
            sectionId: $this->sectionId,
            date: $this->date,
            records: $records,
            markedBy: Auth::id(),
        );

        unset($this->alreadyMarked);

        $this->dispatch('notify', type: 'success', message: 'Attendance saved for '.count($records).' students.');
    }

    /**
     * @return array<int, AttendanceStatus>
     */
    public function statusOptions(): array
    {
        return AttendanceStatus::cases();
    }

    public function render(): View
    {
        return view('livewire.attendance-bulk-marker');
    }
}
