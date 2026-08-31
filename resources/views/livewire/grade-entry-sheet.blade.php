<div class="space-y-6">
    {{-- Toolbar --}}
    <div class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end sm:justify-between">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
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
            <div>
                <label class="block text-sm font-medium text-gray-700">Subject</label>
                <select wire:model.live="subjectId" @disabled(! $sectionId)
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                    <option value="">Select a subject…</option>
                    @foreach ($this->subjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
                @error('subjectId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" wire:click="saveDraft"
                class="inline-flex items-center rounded-lg bg-white px-4 py-2 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                Save draft
            </button>
            <button type="button" wire:click="publish"
                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Publish
            </button>
        </div>
    </div>

    @if ($sectionId && $subjectId)
        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="sticky left-0 z-10 bg-gray-50 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Student</th>
                        @foreach ($this->categories as $category)
                            <th class="px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                {{ $category->name }}
                                <span class="block text-[10px] font-normal normal-case text-gray-400">/{{ $category->max_marks }} · {{ $category->weight }}%</span>
                            </th>
                        @endforeach
                        <th class="px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">%</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Grade</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->students as $student)
                        <tr wire:key="grade-{{ $student->id }}" class="hover:bg-gray-50">
                            <td class="sticky left-0 z-10 bg-white px-4 py-2 text-sm font-medium text-gray-900">
                                <span class="text-gray-400">{{ $student->roll_number }}.</span>
                                {{ $student->first_name }} {{ $student->last_name }}
                            </td>
                            @foreach ($this->categories as $category)
                                <td class="px-2 py-2 text-center">
                                    <input type="number" min="0" max="{{ $category->max_marks }}" step="0.5"
                                        wire:model.live.debounce.400ms="marks.{{ $student->id }}.{{ $category->id }}"
                                        class="w-20 rounded-md border-gray-300 text-center text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 @error('marks.'.$student->id.'.'.$category->id) border-red-500 @enderror" />
                                    @error('marks.'.$student->id.'.'.$category->id)
                                        <p class="mt-0.5 text-[10px] text-red-600">{{ $message }}</p>
                                    @enderror
                                </td>
                            @endforeach
                            <td class="px-3 py-2 text-center text-sm font-semibold text-gray-900">
                                {{ number_format($this->percentageFor($student->id), 1) }}%
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-sm font-bold text-indigo-700">
                                    {{ $this->letterFor($student->id) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $this->categories->count() + 3 }}" class="px-4 py-10 text-center text-sm text-gray-500">
                                No active students enrolled in this section.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-12 text-center text-sm text-gray-500">
            Select a section and subject to begin entering grades.
        </div>
    @endif
</div>
