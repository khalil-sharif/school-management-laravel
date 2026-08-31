<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Grade Point Average</x-slot>
            <div class="text-3xl font-bold text-primary-600">{{ number_format($gpa, 2) }} / 4.00</div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Grade Breakdown</x-slot>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-2">Subject</th>
                        <th class="py-2">Category</th>
                        <th class="py-2">Score</th>
                        <th class="py-2">Grade</th>
                        <th class="py-2">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grades as $grade)
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-2">{{ optional($grade->subject)->name }}</td>
                            <td class="py-2">{{ optional($grade->gradeCategory)->name ?? '-' }}</td>
                            <td class="py-2">{{ $grade->score }} / {{ $grade->max_score }}</td>
                            <td class="py-2 font-medium">{{ $grade->grade_letter ?? '-' }}</td>
                            <td class="py-2 text-gray-500">{{ $grade->remarks }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-2 text-gray-400">No grades recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
