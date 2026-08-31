<?php

namespace App\Livewire;

use App\Exceptions\TimetableConflictException;
use App\Models\Period;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\TimetableSlot;
use App\Services\TimetableService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

class TimetableBuilder extends Component
{
    #[Validate('required|exists:sections,id')]
    public ?int $sectionId = null;

    public array $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

    /**
     * Slot assignments keyed by "day|periodId" => ['subject_id' => x, 'teacher_id' => y, 'room' => z].
     *
     * @var array<string, array<string, mixed>>
     */
    public array $slots = [];

    /**
     * Conflict messages keyed by "day|periodId".
     *
     * @var array<string, string>
     */
    public array $conflicts = [];

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Section>
     */
    #[Computed]
    public function sections()
    {
        return Section::with('classRoom')->orderBy('class_room_id')->orderBy('name')->get();
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Period>
     */
    #[Computed]
    public function periods()
    {
        return Period::orderBy('order')->get();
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
     * @return \Illuminate\Support\Collection<int, \App\Models\Teacher>
     */
    #[Computed]
    public function teachers()
    {
        return Teacher::orderBy('last_name')->get();
    }

    public function key(string $day, int $periodId): string
    {
        return $day.'|'.$periodId;
    }

    public function updatedSectionId(): void
    {
        $this->slots = [];
        $this->conflicts = [];
        $this->loadExisting();
    }

    public function loadExisting(): void
    {
        if (! $this->sectionId) {
            return;
        }

        $timetable = Timetable::where('section_id', $this->sectionId)->first();
        if (! $timetable) {
            return;
        }

        TimetableSlot::where('timetable_id', $timetable->id)->get()->each(function (TimetableSlot $slot) {
            $this->slots[$this->key($slot->day_of_week, $slot->period_id)] = [
                'subject_id' => $slot->subject_id,
                'teacher_id' => $slot->teacher_id,
                'room' => $slot->room,
            ];
        });
    }

    /**
     * Assign a slot; delegate conflict detection to TimetableService.
     */
    public function assign(string $day, int $periodId, TimetableService $service): void
    {
        $this->validate();

        $mapKey = $this->key($day, $periodId);
        $slot = $this->slots[$mapKey] ?? [];

        unset($this->conflicts[$mapKey]);

        if (empty($slot['subject_id']) || empty($slot['teacher_id'])) {
            $this->conflicts[$mapKey] = 'Subject and teacher are required.';

            return;
        }

        try {
            $service->assignSlot(
                sectionId: $this->sectionId,
                day: $day,
                periodId: $periodId,
                subjectId: (int) $slot['subject_id'],
                teacherId: (int) $slot['teacher_id'],
                room: $slot['room'] ?? null,
            );

            $this->dispatch('notify', type: 'success', message: 'Slot assigned.');
        } catch (TimetableConflictException $e) {
            $this->conflicts[$mapKey] = $e->getMessage();
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function clearSlot(string $day, int $periodId, TimetableService $service): void
    {
        $mapKey = $this->key($day, $periodId);
        unset($this->slots[$mapKey], $this->conflicts[$mapKey]);

        if ($this->sectionId) {
            $service->clearSlot(sectionId: $this->sectionId, day: $day, periodId: $periodId);
        }
    }

    public function hasConflict(string $day, int $periodId): bool
    {
        return isset($this->conflicts[$this->key($day, $periodId)]);
    }

    public function render(): View
    {
        return view('livewire.timetable-builder');
    }
}
