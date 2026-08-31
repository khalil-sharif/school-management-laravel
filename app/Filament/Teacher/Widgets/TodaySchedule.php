<?php

namespace App\Filament\Teacher\Widgets;

use App\Models\TimetableSlot;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TodaySchedule extends BaseWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = "Today's Schedule";

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $teacherId = auth()->user()?->teacher?->getKey();
        $dayOfWeek = strtolower(now()->format('l'));

        return $table
            ->query(
                TimetableSlot::query()
                    ->where('teacher_id', $teacherId)
                    ->where('day_of_week', $dayOfWeek)
                    ->with(['period', 'subject'])
                    ->when(
                        \Illuminate\Support\Facades\Schema::hasColumn('timetable_slots', 'period_id'),
                        fn ($q) => $q->orderBy('period_id')
                    )
            )
            ->columns([
                Tables\Columns\TextColumn::make('period.name')
                    ->label('Period'),
                Tables\Columns\TextColumn::make('period.start_time')
                    ->label('Start')
                    ->time(),
                Tables\Columns\TextColumn::make('period.end_time')
                    ->label('End')
                    ->time(),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Subject')
                    ->badge(),
                Tables\Columns\TextColumn::make('room')
                    ->label('Room'),
            ])
            ->emptyStateHeading('No classes scheduled today')
            ->paginated(false);
    }
}
