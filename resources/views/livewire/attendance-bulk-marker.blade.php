<div class="space-y-6" x-data="{
    colors: {
        present: 'bg-green-600 text-white ring-green-600',
        absent: 'bg-red-600 text-white ring-red-600',
        late: 'bg-amber-500 text-white ring-amber-500',
        excused: 'bg-blue-600 text-white ring-blue-600',
    }
}">
    {{-- Toolbar --}}
    <div class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end sm:justify-between">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-gray-700">Section</label>
                <select wire:model.live="sectionId"
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select a section…</option>
                    @foreach ($this->sections as $section)
                        <option value="{{ $section->id }}">
                            {{ $section->classRoom?->name }} - {{ $section->name }}
                        </option>
                    @endforeach
                </select>
                @error('sectionId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Date</label>
                <input type="date" wire:model.live="date"
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                @error('date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" wire:click="markAllPresent"
                class="inline-flex items-center rounded-lg bg-green-50 px-3 py-2 text-sm font-semibold text-green-700 ring-1 ring-inset ring-green-200 hover:bg-green-100">
                Mark all present
            </button>
            <button type="button" wire:click="save"
                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                <span wire:loading.remove wire:target="save">Save attendance</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </div>

    @if ($this->alreadyMarked)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Attendance already exists for this section and date. Saving will update the existing records.
        </div>
    @endif

    {{-- Grid --}}
    @if ($sectionId)
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Roll</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Student</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Remark</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->students as $student)
                        <tr wire:key="att-{{ $student->id }}" class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $student->roll_number }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($student->photo_path)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($student->photo_path) }}"
                                            alt="" class="h-9 w-9 rounded-full object-cover" />
                                    @else
                                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">
                                            {{ strtoupper(substr($student->first_name, 0, 1).substr($student->last_name, 0, 1)) }}
                                        </span>
                                    @endif
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ $student->first_name }} {{ $student->last_name }}</p>
                                        <p class="text-xs text-gray-500">{{ $student->admission_number }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-center gap-1">
                                    @foreach ($this->statusOptions() as $option)
                                        <button type="button"
                                            wire:click="setStatus({{ $student->id }}, '{{ $option->value }}')"
                                            :class="$wire.statuses['{{ $student->id }}'] === '{{ $option->value }}'
                                                ? colors['{{ $option->value }}']
                                                : 'bg-white text-gray-600 ring-gray-300 hover:bg-gray-50'"
                                            class="rounded-md px-2.5 py-1.5 text-xs font-semibold ring-1 ring-inset transition">
                                            {{ $option->label() }}
                                        </button>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <input type="text" wire:model.lazy="remarks.{{ $student->id }}"
                                    placeholder="Optional"
                                    class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500">
                                No active students enrolled in this section.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-12 text-center text-sm text-gray-500">
            Choose a section to start marking attendance.
        </div>
    @endif
</div>
