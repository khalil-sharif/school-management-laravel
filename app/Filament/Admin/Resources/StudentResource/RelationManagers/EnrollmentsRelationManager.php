<?php

namespace App\Filament\Admin\Resources\StudentResource\RelationManagers;

use App\Enums\EnrollmentStatus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $recordTitleAttribute = 'roll_number';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('section_id')
                    ->relationship('section', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('academic_year_id')
                    ->relationship('academicYear', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\TextInput::make('roll_number')
                    ->maxLength(50),
                Forms\Components\Select::make('status')
                    ->options(EnrollmentStatus::class)
                    ->default(EnrollmentStatus::Active->value)
                    ->required(),
                Forms\Components\DatePicker::make('enrolled_at')
                    ->native(false)
                    ->default(now()),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('roll_number')
            ->columns([
                Tables\Columns\TextColumn::make('section.name')
                    ->label('Section')
                    ->badge(),
                Tables\Columns\TextColumn::make('academicYear.name')
                    ->label('Academic Year'),
                Tables\Columns\TextColumn::make('roll_number'),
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
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(EnrollmentStatus::class),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
