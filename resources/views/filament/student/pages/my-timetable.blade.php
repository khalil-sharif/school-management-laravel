<x-filament-panels::page>
    <div class="space-y-6">
        @foreach ($days as $day)
            @php $daySlots = ($slots[$day] ?? collect())->sortBy(fn ($s) => optional($s->period)->start_time); @endphp
            <x-filament::section>
                <x-slot name="heading">{{ ucfirst($day) }}</x-slot>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="py-2">Period</th>
                            <th class="py-2">Time</th>
                            <th class="py-2">Subject</th>
                            <th class="py-2">Teacher</th>
                            <th class="py-2">Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daySlots as $slot)
                            <tr class="border-t border-gray-100 dark:border-gray-700">
                                <td class="py-2">{{ optional($slot->period)->name }}</td>
                                <td class="py-2">
                                    {{ optional($slot->period)->start_time }} - {{ optional($slot->period)->end_time }}
                                </td>
                                <td class="py-2">{{ optional($slot->subject)->name }}</td>
                                <td class="py-2">
                                    {{ $slot->teacher ? trim($slot->teacher->first_name . ' ' . $slot->teacher->last_name) : '-' }}
                                </td>
                                <td class="py-2">{{ $slot->room ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-2 text-gray-400">No classes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
