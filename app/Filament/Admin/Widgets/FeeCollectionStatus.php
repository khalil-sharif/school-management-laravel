<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\FeeStatus;
use App\Models\Fee;
use Filament\Widgets\ChartWidget;

class FeeCollectionStatus extends ChartWidget
{
    protected static ?string $heading = 'Fee Collection Status';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $collected = (float) Fee::where('status', FeeStatus::Paid->value)->sum('amount');
        $partial = (float) Fee::where('status', FeeStatus::Partial->value)->sum('amount');
        $pending = (float) Fee::where('status', FeeStatus::Pending->value)->sum('amount');
        $overdue = (float) Fee::where('status', FeeStatus::Overdue->value)->sum('amount');

        return [
            'datasets' => [
                [
                    'label' => 'Amount',
                    'data' => [$collected, $partial, $pending, $overdue],
                    'backgroundColor' => [
                        '#22c55e', // collected - green
                        '#f59e0b', // partial - amber
                        '#94a3b8', // pending - gray
                        '#ef4444', // overdue - red
                    ],
                ],
            ],
            'labels' => ['Collected', 'Partial', 'Pending', 'Overdue'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
