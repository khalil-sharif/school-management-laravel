<x-filament-panels::page>
    @forelse ($children as $index => $child)
        @php
            $student = $child['student'];
            $name = trim($student->first_name . ' ' . $student->last_name);
        @endphp

        <x-filament::section class="mb-6" collapsible :collapsed="$index > 0">
            <x-slot name="heading">{{ $name }}</x-slot>
            <x-slot name="description">
                {{ optional($student->section)->name ?? 'No section' }} &middot; Adm #{{ $student->admission_number }}
            </x-slot>

            {{-- Tabs per child --}}
            <div x-data="{ tab: 'attendance' }" class="space-y-4">
                <div class="flex gap-2 border-b border-gray-200 dark:border-gray-700">
                    <button type="button" @click="tab = 'attendance'"
                        :class="tab === 'attendance' ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500'"
                        class="border-b-2 px-3 py-2 text-sm font-medium">Attendance</button>
                    <button type="button" @click="tab = 'grades'"
                        :class="tab === 'grades' ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500'"
                        class="border-b-2 px-3 py-2 text-sm font-medium">Grades</button>
                    <button type="button" @click="tab = 'fees'"
                        :class="tab === 'fees' ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500'"
                        class="border-b-2 px-3 py-2 text-sm font-medium">Fees</button>
                </div>

                {{-- Attendance --}}
                <div x-show="tab === 'attendance'">
                    @if ($child['attendanceRate'] !== null)
                        <p class="text-sm">This month's attendance:
                            <span class="font-semibold">{{ $child['attendanceRate'] }}%</span>
                            ({{ $child['attendanceCount'] }} records)
                        </p>
                    @else
                        <p class="text-sm text-gray-400">No attendance records this month.</p>
                    @endif
                </div>

                {{-- Grades --}}
                <div x-show="tab === 'grades'" style="display:none;">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500">
                                <th class="py-2">Subject</th>
                                <th class="py-2">Score</th>
                                <th class="py-2">Grade</th>
                                <th class="py-2">Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($student->grades as $grade)
                                <tr class="border-t border-gray-100 dark:border-gray-700">
                                    <td class="py-2">{{ optional($grade->subject)->name }}</td>
                                    <td class="py-2">{{ $grade->score }} / {{ $grade->max_score }}</td>
                                    <td class="py-2 font-medium">{{ $grade->grade_letter ?? '-' }}</td>
                                    <td class="py-2 text-gray-500">{{ $grade->remarks }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-2 text-gray-400">No grades yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Fees --}}
                <div x-show="tab === 'fees'" style="display:none;">
                    <p class="mb-3 text-sm">Outstanding balance:
                        <span class="font-semibold text-danger-600">${{ number_format((float) $child['outstanding'], 2) }}</span>
                    </p>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500">
                                <th class="py-2">Fee Type</th>
                                <th class="py-2">Amount</th>
                                <th class="py-2">Due</th>
                                <th class="py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($student->fees as $fee)
                                @php $status = optional($fee->status)->value ?? $fee->status; @endphp
                                <tr class="border-t border-gray-100 dark:border-gray-700">
                                    <td class="py-2">{{ optional($fee->feeType)->name }}</td>
                                    <td class="py-2">${{ number_format((float) $fee->amount, 2) }}</td>
                                    <td class="py-2">{{ optional($fee->due_date) ? \Illuminate\Support\Carbon::parse($fee->due_date)->format('M d, Y') : '-' }}</td>
                                    <td class="py-2 capitalize">{{ $status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-2 text-gray-400">No fees.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if ($child['outstanding'] > 0)
                        <div class="mt-4">
                            {{-- FeePaymentForm Livewire component (Stripe) defined in app/Livewire. --}}
                            @livewire(\App\Livewire\FeePaymentForm::class, ['studentId' => $student->getKey()], key('fee-payment-' . $student->getKey()))
                        </div>
                    @endif
                </div>
            </div>
        </x-filament::section>
    @empty
        <x-filament::section>
            <p class="text-gray-500">No children are linked to your account.</p>
        </x-filament::section>
    @endforelse
</x-filament-panels::page>
