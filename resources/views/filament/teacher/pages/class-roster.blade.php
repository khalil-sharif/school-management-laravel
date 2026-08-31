<x-filament-panels::page>
    <div class="space-y-6">
        @forelse ($sections as $section)
            <x-filament::section>
                <x-slot name="heading">
                    {{ optional($section->classRoom)->name }} — {{ $section->name }}
                </x-slot>
                <x-slot name="description">
                    {{ $section->students->count() }} students
                </x-slot>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="py-2">Admission #</th>
                            <th class="py-2">Name</th>
                            <th class="py-2">Gender</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($section->students as $student)
                            <tr class="border-t border-gray-100 dark:border-gray-700">
                                <td class="py-2">{{ $student->admission_number }}</td>
                                <td class="py-2">{{ trim($student->first_name . ' ' . $student->last_name) }}</td>
                                <td class="py-2">{{ optional($student->gender)->value ?? $student->gender }}</td>
                                <td class="py-2">{{ optional($student->status)->value ?? $student->status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-2 text-gray-400">No students in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-filament::section>
        @empty
            <x-filament::section>
                <p class="text-gray-500">You have no assigned classes yet.</p>
            </x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>
