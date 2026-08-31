<div class="space-y-6">
    {{-- Toolbar --}}
    <div class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-2">
            <button type="button" wire:click="previousMonth"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">&larr;</button>
            <h2 class="min-w-[10rem] text-center text-lg font-semibold text-gray-900">{{ $this->monthLabel }}</h2>
            <button type="button" wire:click="nextMonth"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">&rarr;</button>
            <button type="button" wire:click="goToday"
                class="ml-2 rounded-lg bg-gray-100 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">Today</button>
        </div>
        <div>
            <select wire:model.live="academicYearId"
                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">All academic years</option>
                @foreach ($this->academicYears as $year)
                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Calendar grid --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="grid grid-cols-7 border-b border-gray-200 bg-gray-50 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
            @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dow)
                <div class="px-2 py-2">{{ $dow }}</div>
            @endforeach
        </div>
        <div class="grid grid-cols-7">
            @foreach ($this->calendarWeeks as $week)
                @foreach ($week as $cell)
                    <div class="min-h-[7rem] border-b border-r border-gray-100 p-1.5 align-top {{ $cell['day'] ? '' : 'bg-gray-50' }}">
                        @if ($cell['day'])
                            <div class="flex items-center justify-between">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-medium {{ $cell['today'] ? 'bg-indigo-600 text-white' : 'text-gray-600' }}">
                                    {{ $cell['day'] }}
                                </span>
                            </div>
                            <div class="mt-1 space-y-1">
                                @foreach (($this->examsByDay[$cell['day']] ?? []) as $exam)
                                    <div wire:key="exam-{{ $exam->id }}"
                                        class="rounded-md border-l-2 border-indigo-500 bg-indigo-50 px-1.5 py-1 text-[11px] leading-tight">
                                        <p class="font-semibold text-indigo-900">{{ $exam->subject?->name ?? $exam->name }}</p>
                                        <p class="text-indigo-700">
                                            {{ \Illuminate\Support\Str::of($exam->start_time)->substr(0, 5) }}–{{ \Illuminate\Support\Str::of($exam->end_time)->substr(0, 5) }}
                                        </p>
                                        <p class="text-indigo-600">{{ $exam->room }}</p>
                                        @if ($exam->subject?->classRoom)
                                            <p class="text-[10px] text-indigo-500">{{ $exam->subject->classRoom->name }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- Legend / upcoming list --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 text-sm text-gray-500 shadow-sm">
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-sm border-l-2 border-indigo-500 bg-indigo-50"></span>
            Scheduled exam — subject, time slot, and room shown per day.
        </span>
    </div>
</div>
