<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Upcoming Assessments</x-slot>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500">
                    <th class="py-2">Assessment</th>
                    <th class="py-2">Subject</th>
                    <th class="py-2">Date</th>
                    <th class="py-2">Total Marks</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($upcoming as $exam)
                    <tr class="border-t border-gray-100 dark:border-gray-700">
                        <td class="py-2">{{ $exam->name }}</td>
                        <td class="py-2">{{ optional($exam->subject)->name ?? '-' }}</td>
                        <td class="py-2">{{ optional($exam->exam_date) ? \Illuminate\Support\Carbon::parse($exam->exam_date)->format('M d, Y') : '-' }}</td>
                        <td class="py-2">{{ $exam->total_marks }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-2 text-gray-400">No upcoming assessments.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
