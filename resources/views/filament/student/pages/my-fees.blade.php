<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Outstanding Balance</x-slot>
            <div class="text-3xl font-bold text-danger-600">${{ number_format((float) $outstanding, 2) }}</div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Fee History</x-slot>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-2">Fee Type</th>
                        <th class="py-2">Amount</th>
                        <th class="py-2">Due Date</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fees as $fee)
                        @php $status = optional($fee->status)->value ?? $fee->status; @endphp
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-2">{{ optional($fee->feeType)->name }}</td>
                            <td class="py-2">${{ number_format((float) $fee->amount, 2) }}</td>
                            <td class="py-2">{{ optional($fee->due_date) ? \Illuminate\Support\Carbon::parse($fee->due_date)->format('M d, Y') : '-' }}</td>
                            <td class="py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium
                                    @class([
                                        'bg-green-100 text-green-800' => $status === 'paid',
                                        'bg-amber-100 text-amber-800' => $status === 'partial',
                                        'bg-gray-100 text-gray-800' => $status === 'pending',
                                        'bg-red-100 text-red-800' => $status === 'overdue',
                                    ])">
                                    {{ ucfirst($status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-2 text-gray-400">No fee records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
