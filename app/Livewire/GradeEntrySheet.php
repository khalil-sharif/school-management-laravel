<?php

namespace App\Livewire;

use App\Models\GradeCategory;
use App\Models\Section;
use App\Models\Subject;
use App\Services\GradeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

class GradeEntrySheet extends Component
{
    #[Validate('required|exists:sections,id')]
    public ?int $sectionId = null;

    #[Validate('required|exists:subjects,id')]
    public ?int $subjectId = null;

    /**
     * Nested marks map: marks[studentId][categoryId] = obtained marks.
     *
     * @var array<int, array<int, int|string|null>>
     */
    public array $marks = [];

    public function mount(): void
    {
        //
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Section>
     */
    #[Computed]
    public function sections()
    {
        return Section::with('classRoom')->orderBy('class_room_id')->orderBy('name')->get();
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Subject>
     */
    #[Computed]
    public function subjects()
    {
        if (! $this->sectionId) {
            return collect();
        }

        $classRoomId = Section::find($this->sectionId)?->class_room_id;

        return Subject::where('class_room_id', $classRoomId)->orderBy('name')->get();
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\GradeCategory>
     */
    #[Computed]
    public function categories()
    {
        return GradeCategory::orderBy('id')->get();
    }

    /**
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
            ->with('student')
            ->orderBy('roll_number')
            ->get()
            ->map(fn ($e) => tap($e->student, fn ($s) => $s->roll_number = $e->roll_number)) ?? collect();
    }

    public function updatedSectionId(): void
    {
        $this->subjectId = null;
        $this->marks = [];
    }

    public function updatedSubjectId(): void
    {
        $this->loadExisting();
    }

    public function loadExisting(): void
    {
        $this->marks = [];

        if (! $this->sectionId || ! $this->subjectId) {
            return;
        }

        $studentIds = $this->students()->pluck('id');

        \App\Models\Grade::query()
            ->where('subject_id', $this->subjectId)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->each(function ($grade) {
                $this->marks[$grade->student_id][$grade->grade_category_id] = $grade->marks_obtained;
            });
    }

    /**
     * Weighted percentage for a single student across all categories.
     */
    public function percentageFor(int $studentId): float
    {
        $weightedScore = 0.0;
        $totalWeight = 0.0;

        foreach ($this->categories() as $category) {
            $obtained = $this->marks[$studentId][$category->id] ?? null;
            if ($obtained === null || $obtained === '') {
                continue;
            }
            $max = max((int) $category->max_marks, 1);
            $weight = (float) $category->weight;
            $weightedScore += ($obtained / $max) * $weight;
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0) {
            return 0.0;
        }

        return round(($weightedScore / $totalWeight) * 100, 2);
    }

    public function letterFor(int $studentId): string
    {
        $pct = $this->percentageFor($studentId);

        foreach (config('school.grading.scale') as $band) {
            if ($pct >= $band['min']) {
                return $band['letter'];
            }
        }

        return 'F';
    }

    /**
     * Validate that no cell exceeds its category max marks.
     */
    protected function validateMaxMarks(): bool
    {
        $categories = $this->categories()->keyBy('id');
        $ok = true;

        foreach ($this->marks as $studentId => $cells) {
            foreach ($cells as $categoryId => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $max = (int) ($categories[$categoryId]->max_marks ?? 100);
                if (! is_numeric($value) || $value < 0 || $value > $max) {
                    $this->addError("marks.$studentId.$categoryId", "Must be between 0 and $max.");
                    $ok = false;
                }
            }
        }

        return $ok;
    }

    public function saveDraft(GradeService $service): void
    {
        $this->persist($service, publish: false);
    }

    public function publish(GradeService $service): void
    {
        $this->persist($service, publish: true);
    }

    protected function persist(GradeService $service, bool $publish): void
    {
        $this->validate();
        $this->resetErrorBag('marks.*');

        if (! $this->validateMaxMarks()) {
            $this->dispatch('notify', type: 'error', message: 'Fix invalid marks before saving.');

            return;
        }

        $categories = $this->categories()->keyBy('id');

        $rows = [];
        foreach ($this->marks as $studentId => $cells) {
            foreach ($cells as $categoryId => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $rows[] = [
                    'student_id' => (int) $studentId,
                    'grade_category_id' => (int) $categoryId,
                    'marks_obtained' => (float) $value,
                    'max_marks' => (int) ($categories[$categoryId]->max_marks ?? 100),
                ];
            }
        }

        if (empty($rows)) {
            $this->dispatch('notify', type: 'error', message: 'Enter at least one mark.');

            return;
        }

        $service->saveSheet(
            subjectId: $this->subjectId,
            rows: $rows,
            recordedBy: Auth::id(),
            publish: $publish,
        );

        $this->dispatch('notify', type: 'success', message: $publish ? 'Grades published.' : 'Draft saved.');
    }

    public function render(): View
    {
        return view('livewire.grade-entry-sheet');
    }
}
