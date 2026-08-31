<div class="space-y-6">
    <div class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end sm:justify-between">
        <div class="w-full sm:max-w-xs">
            <label class="block text-sm font-medium text-gray-700">Section</label>
            <select wire:model.live="sectionId"
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select a section…</option>
                @foreach ($this->sections as $section)
                    <option value="{{ $section->id }}">{{ $section->classRoom?->name }} - {{ $section->name }}</option>
                @endforeach
            </select>
            @error('sectionId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <p class="text-xs text-gray-500">Room and teacher conflicts are checked on assign and highlighted in red.</p>
    </div>

    @if ($sectionId)
        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full border-separate border-spacing-0">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 border-b border-gray-200 bg-gray-50 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Period</th>
                        @foreach ($days as $day)
                            <th class="border-b border-l border-gray-200 bg-gray-50 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                {{ ucfirst($day) }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->periods as $period)
                        <tr>
                            <td class="sticky left-0 z-10 border-b border-gray-100 bg-white px-3 py-2 align-top text-xs font-medium text-gray-700">
                                {{ $period->name }}
                                <span class="block text-[10px] text-gray-400">{{ \Illuminate\Support\Str::of($period->start_time)->substr(0,5) }}–{{ \Illuminate\Support\Str::of($period->end_time)->substr(0,5) }}</span>
                            </td>
                            @foreach ($days as $day)
                                @php $k = $day.'|'.$period->id; @endphp
                                <td class="border-b border-l border-gray-100 p-1.5 align-top {{ $this->hasConflict($day, $period->id) ? 'bg-red-50' : '' }}">
                                    @if ($period->is_break)
                                        <div class="flex h-full items-center justify-center py-4 text-[11px] font-medium uppercase tracking-wide text-gray-400">Break</div>
                                    @else
                                        <div wire:key="slot-{{ $k }}"
                                            class="space-y-1 rounded-lg border p-1.5 {{ $this->hasConflict($day, $period->id) ? 'border-red-400' : 'border-gray-200' }}">
                                            <select wire:model="slots.{{ $k }}.subject_id"
                                                class="w-full rounded border-gray-300 text-[11px] focus:border-indigo-500 focus:ring-indigo-500">
                                                <option value="">Subject…</option>
                                                @foreach ($this->subjects as $subject)
                                                    <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                                @endforeach
                                            </select>
                                            <select wire:model="slots.{{ $k }}.teacher_id"
                                                class="w-full rounded border-gray-300 text-[11px] focus:border-indigo-500 focus:ring-indigo-500">
                                                <option value="">Teacher…</option>
                                                @foreach ($this->teachers as $teacher)
                                                    <option value="{{ $teacher->id }}">{{ $teacher->first_name }} {{ $teacher->last_name }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" wire:model="slots.{{ $k }}.room" placeholder="Room"
                                                class="w-full rounded border-gray-300 text-[11px] focus:border-indigo-500 focus:ring-indigo-500" />
                                            <div class="flex items-center justify-between gap-1 pt-0.5">
                                                <button type="button" wire:click="assign('{{ $day }}', {{ $period->id }})"
                                                    class="rounded bg-indigo-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-indigo-500">Assign</button>
                                                <button type="button" wire:click="clearSlot('{{ $day }}', {{ $period->id }})"
                                                    class="rounded px-2 py-1 text-[10px] font-semibold text-gray-500 hover:text-red-600">Clear</button>
                                            </div>
                                            @if ($this->hasConflict($day, $period->id))
                                                <p class="text-[10px] font-medium text-red-600">{{ $conflicts[$k] }}</p>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-12 text-center text-sm text-gray-500">
            Select a section to build its weekly timetable.
        </div>
    @endif
</div>
