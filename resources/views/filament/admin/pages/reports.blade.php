<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Attendance summary --}}
        <x-filament::section>
            <x-slot name="heading">Attendance Summary</x-slot>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-2">Status</th>
                        <th class="py-2">Count</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attendanceSummary as $status => $count)
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-2">{{ \Illuminate\Support\Str::headline($status) }}</td>
                            <td class="py-2 font-medium">{{ $count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-2 text-gray-400">No attendance records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        {{-- Grade distribution --}}
        <x-filament::section>
            <x-slot name="heading">Grade Distribution</x-slot>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-2">Grade</th>
                        <th class="py-2">Count</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($gradeDistribution as $grade => $count)
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-2">{{ $grade }}</td>
                            <td class="py-2 font-medium">{{ $count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-2 text-gray-400">No grades recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        {{-- Fee collection --}}
        <x-filament::section>
            <x-slot name="heading">Fee Collection</x-slot>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-2">Status</th>
                        <th class="py-2">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($feeCollection as $status => $amount)
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-2">{{ \Illuminate\Support\Str::headline($status) }}</td>
                            <td class="py-2 font-medium">${{ number_format((float) $amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-2 text-gray-400">No fee records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        {{-- Class rankings --}}
        <x-filament::section>
            <x-slot name="heading">Class Rankings (by avg. score)</x-slot>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-2">#</th>
                        <th class="py-2">Section</th>
                        <th class="py-2">Students</th>
                        <th class="py-2">Avg. Score</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($classRankings as $i => $row)
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-2">{{ $i + 1 }}</td>
                            <td class="py-2">{{ $row['section'] }}</td>
                            <td class="py-2">{{ $row['students'] }}</td>
                            <td class="py-2 font-medium">{{ $row['average'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-2 text-gray-400">No sections found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
