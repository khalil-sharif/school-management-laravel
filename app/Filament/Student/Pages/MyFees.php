<?php

namespace App\Filament\Student\Pages;

use App\Enums\FeeStatus;
use App\Models\Fee;
use Filament\Pages\Page;

class MyFees extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'My Fees';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.student.pages.my-fees';

    public function getViewData(): array
    {
        $studentId = auth()->user()?->student?->getKey();

        $fees = Fee::query()
            ->where('student_id', $studentId)
            ->with('feeType')
            ->orderByDesc('due_date')
            ->get();

        $outstanding = $fees
            ->filter(fn ($fee) => (optional($fee->status)->value ?? $fee->status) !== FeeStatus::Paid->value)
            ->sum('amount');

        return [
            'fees' => $fees,
            'outstanding' => $outstanding,
        ];
    }
}
