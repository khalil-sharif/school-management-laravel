<div class="space-y-6">
    {{-- Controls (hidden when printing) --}}
    <div class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end sm:justify-between print:hidden">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-gray-700">Student</label>
                <select wire:model.live="studentId"
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select a student…</option>
                    @foreach ($this->students as $student)
                        <option value="{{ $student->id }}">{{ $student->first_name }} {{ $student->last_name }} ({{ $student->admission_number }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Academic Year</label>
                <select wire:model.live="academicYearId"
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($this->academicYears as $year)
                        <option value="{{ $year->id }}">{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()"
                class="inline-flex items-center rounded-lg bg-white px-4 py-2 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                Print
            </button>
            <button type="button" wire:click="exportPdf"
                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Export PDF
            </button>
        </div>
    </div>

    @php $report = $this->report; @endphp

    @if ($report)
        <div class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-8 shadow-sm print:border-0 print:shadow-none">
            {{-- School header --}}
            <div class="flex items-center justify-between border-b border-gray-200 pb-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">{{ data_get($report, 'school.name', config('app.name')) }}</h1>
                    <p class="text-sm text-gray-500">{{ data_get($report, 'school.address', 'Academic Report Card') }}</p>
                </div>
                <div class="text-right text-sm text-gray-600">
                    <p class="font-semibold">{{ data_get($report, 'academic_year.name') }}</p>
                    <p>Report Card</p>
                </div>
            </div>

            {{-- Student identity --}}
            <div class="mt-6 flex items-start gap-6">
                @if (data_get($report, 'student.photo_url'))
                    <img src="{{ data_get($report, 'student.photo_url') }}" alt="" class="h-24 w-20 rounded object-cover ring-1 ring-gray-200" />
                @else
                    <div class="flex h-24 w-20 items-center justify-center rounded bg-indigo-50 text-2xl font-bold text-indigo-600">
                        {{ strtoupper(substr(data_get($report, 'student.first_name', ''), 0, 1)) }}
                    </div>
                @endif
                <div class="grid flex-1 grid-cols-2 gap-y-2 text-sm">
                    <div><span class="text-gray-500">Name:</span> <span class="font-medium text-gray-900">{{ data_get($report, 'student.name') }}</span></div>
                    <div><span class="text-gray-500">Admission #:</span> <span class="font-medium text-gray-900">{{ data_get($report, 'student.admission_number') }}</span></div>
                    <div><span class="text-gray-500">Class:</span> <span class="font-medium text-gray-900">{{ data_get($report, 'student.class') }}</span></div>
                    <div><span class="text-gray-500">Roll #:</span> <span class="font-medium text-gray-900">{{ data_get($report, 'student.roll_number') }}</span></div>
                </div>
            </div>

            {{-- Grades --}}
            <div class="mt-6 overflow-hidden rounded-lg border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left font-semibold text-gray-600">Subject</th>
                            <th class="px-4 py-2 text-right font-semibold text-gray-600">Marks</th>
                            <th class="px-4 py-2 text-right font-semibold text-gray-600">Max</th>
                            <th class="px-4 py-2 text-right font-semibold text-gray-600">%</th>
                            <th class="px-4 py-2 text-center font-semibold text-gray-600">Grade</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach (data_get($report, 'subjects', []) as $row)
                            <tr>
                                <td class="px-4 py-2 text-gray-900">{{ data_get($row, 'name') }}</td>
                                <td class="px-4 py-2 text-right text-gray-700">{{ data_get($row, 'marks_obtained') }}</td>
                                <td class="px-4 py-2 text-right text-gray-700">{{ data_get($row, 'max_marks') }}</td>
                                <td class="px-4 py-2 text-right text-gray-700">{{ number_format((float) data_get($row, 'percentage', 0), 1) }}%</td>
                                <td class="px-4 py-2 text-center font-semibold text-gray-900">{{ data_get($row, 'letter_grade') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-4 py-2 font-semibold text-gray-700">Overall</td>
                            <td colspan="2"></td>
                            <td class="px-4 py-2 text-right font-bold text-gray-900">{{ number_format((float) data_get($report, 'overall.percentage', 0), 1) }}%</td>
                            <td class="px-4 py-2 text-center font-bold text-indigo-700">{{ data_get($report, 'overall.letter_grade') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Attendance summary + GPA --}}
            <div class="mt-6 grid grid-cols-2 gap-6 text-sm sm:grid-cols-4">
                <div class="rounded-lg bg-green-50 p-3 text-center">
                    <p class="text-xs text-green-700">Present</p>
                    <p class="text-lg font-bold text-green-800">{{ data_get($report, 'attendance.present', 0) }}</p>
                </div>
                <div class="rounded-lg bg-red-50 p-3 text-center">
                    <p class="text-xs text-red-700">Absent</p>
                    <p class="text-lg font-bold text-red-800">{{ data_get($report, 'attendance.absent', 0) }}</p>
                </div>
                <div class="rounded-lg bg-amber-50 p-3 text-center">
                    <p class="text-xs text-amber-700">Late</p>
                    <p class="text-lg font-bold text-amber-800">{{ data_get($report, 'attendance.late', 0) }}</p>
                </div>
                <div class="rounded-lg bg-indigo-50 p-3 text-center">
                    <p class="text-xs text-indigo-700">GPA</p>
                    <p class="text-lg font-bold text-indigo-800">{{ number_format((float) data_get($report, 'overall.gpa', 0), 2) }}</p>
                </div>
            </div>

            {{-- Teacher remarks --}}
            <div class="mt-6">
                <label class="block text-sm font-medium text-gray-700 print:font-semibold">Teacher's Remarks</label>
                <textarea wire:model="remarks" rows="3" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 print:hidden"
                    placeholder="Enter remarks to include in the exported PDF…">{{ data_get($report, 'remarks') }}</textarea>
                <p class="mt-1 hidden text-sm text-gray-700 print:block">{{ $remarks ?: data_get($report, 'remarks') }}</p>
            </div>

            <div class="mt-10 flex justify-between text-xs text-gray-500">
                <div class="border-t border-gray-300 pt-1">Class Teacher</div>
                <div class="border-t border-gray-300 pt-1">Principal</div>
            </div>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-12 text-center text-sm text-gray-500 print:hidden">
            Select a student and academic year to view the report card.
        </div>
    @endif
</div>
