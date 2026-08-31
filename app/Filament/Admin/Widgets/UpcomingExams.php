<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\ExamStatus;
use App\Models\Exam;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class UpcomingExams extends BaseWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Upcoming Exams';

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Exam::query()
                    ->whereDate('exam_date', '>=', today())
                    ->whereIn('status', [ExamStatus::Scheduled->value, ExamStatus::InProgress->value])
                    ->orderBy('exam_date')
            )
            ->columns([
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Subject')
                    ->badge(),
                Tables\Columns\TextColumn::make('exam_date')
                    ->date(),
                Tables\Columns\TextColumn::make('total_marks')
                    ->label('Total Marks'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (ExamStatus $state): string => match ($state) {
                        ExamStatus::Scheduled => 'gray',
                        ExamStatus::InProgress => 'warning',
                        ExamStatus::Completed => 'info',
                        ExamStatus::ResultsPublished => 'success',
                    }),
            ])
            ->paginated([5, 10]);
    }
}
