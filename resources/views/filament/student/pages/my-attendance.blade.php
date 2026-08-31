<x-filament-panels::page>
    @php
        $start = $month->copy()->startOfMonth();
        $daysInMonth = $month->daysInMonth;
        $leading = $start->dayOfWeek; // 0 (Sun) - 6 (Sat)
        $colors = [
            'present' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'late' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
            'excused' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
            'absent' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        ];
    @endphp

    <x-filament::section>
        <x-slot name="heading">{{ $month->format('F Y') }}</x-slot>

        <div class="grid grid-cols-7 gap-2 text-center text-xs font-medium text-gray-500">
            @foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d)
                <div>{{ $d }}</div>
            @endforeach
        </div>

        <div class="mt-2 grid grid-cols-7 gap-2">
            @for ($i = 0; $i < $leading; $i++)
                <div></div>
            @endfor

            @for ($day = 1; $day <= $daysInMonth; $day++)
                @php
                    $dateStr = $month->copy()->day($day)->toDateString();
                    $record = $records[$dateStr] ?? null;
                    $status = $record ? (optional($record->status)->value ?? $record->status) : null;
                    $class = $status && isset($colors[$status]) ? $colors[$status] : 'bg-gray-50 text-gray-400 dark:bg-gray-800';
                @endphp
                <div class="rounded-lg p-2 text-center text-sm {{ $class }}">
                    <div class="font-medium">{{ $day }}</div>
                    @if ($status)
                        <div class="text-[10px] capitalize">{{ $status }}</div>
                    @endif
                </div>
            @endfor
        </div>

        <div class="mt-4 flex flex-wrap gap-4 text-xs">
            @foreach ($colors as $label => $class)
                <div class="flex items-center gap-1">
                    <span class="inline-block h-3 w-3 rounded {{ $class }}"></span>
                    <span class="capitalize">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-panels::page>
