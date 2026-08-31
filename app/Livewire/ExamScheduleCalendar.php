<?php

namespace App\Livewire;

use App\Models\AcademicYear;
use App\Models\Exam;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ExamScheduleCalendar extends Component
{
    public ?int $academicYearId = null;

    public int $year;

    public int $month;

    public function mount(): void
    {
        $this->academicYearId = AcademicYear::where('is_current', true)->value('id');
        $this->year = (int) now()->year;
        $this->month = (int) now()->month;
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\AcademicYear>
     */
    #[Computed]
    public function academicYears()
    {
        return AcademicYear::orderByDesc('start_date')->get();
    }

    public function previousMonth(): void
    {
        $date = Carbon::create($this->year, $this->month, 1)->subMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function nextMonth(): void
    {
        $date = Carbon::create($this->year, $this->month, 1)->addMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function goToday(): void
    {
        $this->year = (int) now()->year;
        $this->month = (int) now()->month;
    }

    #[Computed]
    public function monthLabel(): string
    {
        return Carbon::create($this->year, $this->month, 1)->format('F Y');
    }

    /**
     * Exams in the visible month keyed by day-of-month.
     *
     * @return array<int, \Illuminate\Support\Collection<int, \App\Models\Exam>>
     */
    #[Computed]
    public function examsByDay(): array
    {
        $start = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $end = (clone $start)->endOfMonth();

        $query = Exam::query()
            ->with('subject.classRoom')
            ->whereBetween('exam_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('start_time');

        if ($this->academicYearId) {
            $query->where('academic_year_id', $this->academicYearId);
        }

        return $query->get()
            ->groupBy(fn (Exam $exam) => (int) Carbon::parse($exam->exam_date)->day)
            ->all();
    }

    /**
     * Calendar grid: array of weeks, each a list of ['day' => int|null, 'today' => bool].
     *
     * @return array<int, array<int, array{day: ?int, today: bool}>>
     */
    #[Computed]
    public function calendarWeeks(): array
    {
        $first = Carbon::create($this->year, $this->month, 1);
        $daysInMonth = $first->daysInMonth;
        $leading = (int) $first->dayOfWeek; // 0 = Sunday

        $cells = [];
        for ($i = 0; $i < $leading; $i++) {
            $cells[] = ['day' => null, 'today' => false];
        }
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $cells[] = [
                'day' => $d,
                'today' => Carbon::create($this->year, $this->month, $d)->isToday(),
            ];
        }
        while (count($cells) % 7 !== 0) {
            $cells[] = ['day' => null, 'today' => false];
        }

        return array_chunk($cells, 7);
    }

    public function render(): View
    {
        return view('livewire.exam-schedule-calendar');
    }
}
