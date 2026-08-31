<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentEnrollments extends BaseWidget
{
    protected static ?int $sort = 5;

    protected static ?string $heading = 'Recent Enrollments';

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Enrollment::query()->latest('enrolled_at')
            )
            ->columns([
                Tables\Columns\TextColumn::make('student.admission_number')
                    ->label('Student')
                    ->formatStateUsing(fn ($record) => $record->student?->user?->name ?? '-'),
                Tables\Columns\TextColumn::make('section.name')
                    ->label('Section')
                    ->badge(),
                Tables\Columns\TextColumn::make('academicYear.name')
                    ->label('Year'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (EnrollmentStatus $state): string => match ($state) {
                        EnrollmentStatus::Active => 'success',
                        EnrollmentStatus::Completed => 'info',
                        EnrollmentStatus::Transferred => 'warning',
                    }),
                Tables\Columns\TextColumn::make('enrolled_at')
                    ->date(),
            ])
            ->paginated([5, 10]);
    }
}
