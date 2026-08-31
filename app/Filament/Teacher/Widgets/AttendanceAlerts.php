<?php

namespace App\Filament\Teacher\Widgets;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Section;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class AttendanceAlerts extends BaseWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Attendance Alerts (last 30 days)';

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $teacherId = auth()->user()?->teacher?->getKey();
        $sectionIds = Section::query()
            ->where('class_teacher_id', $teacherId)
            ->pluck('id');

        return $table
            ->query(
                Attendance::query()
                    ->whereIn('section_id', $sectionIds)
                    ->where('status', AttendanceStatus::Absent->value)
                    ->whereDate('date', '>=', now()->subDays(30))
                    ->with('student')
                    ->latest('date')
            )
            ->columns([
                Tables\Columns\TextColumn::make('student.admission_number')
                    ->label('Student')
                    ->formatStateUsing(fn ($record) => $record->student?->user?->name ?? '-'),
                Tables\Columns\TextColumn::make('date')
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color('danger'),
                Tables\Columns\TextColumn::make('remarks')
                    ->limit(30),
            ])
            ->emptyStateHeading('No recent absences')
            ->paginated([5, 10]);
    }
}
