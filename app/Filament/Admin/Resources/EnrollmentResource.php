<?php

namespace App\Filament\Admin\Resources;

use App\Enums\EnrollmentStatus;
use App\Filament\Admin\Resources\EnrollmentResource\Pages;
use App\Models\Enrollment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EnrollmentResource extends Resource
{
    protected static ?string $model = Enrollment::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('student_id')
                    ->relationship('student', 'admission_number')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->admission_number . ' — ' . ($record->user?->name ?? ''))
                    ->searchable()
                    ->preload()
                    ->required(),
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

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.admission_number')
                    ->label('Student')
                    ->formatStateUsing(fn ($record) => $record->student?->user?->name ?? '-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('section.name')
                    ->label('Section')
                    ->badge(),
                Tables\Columns\TextColumn::make('academicYear.name')
                    ->label('Year'),
                Tables\Columns\TextColumn::make('roll_number'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (EnrollmentStatus $state): string => match ($state) {
                        EnrollmentStatus::Active => 'success',
                        EnrollmentStatus::Completed => 'info',
                        EnrollmentStatus::Transferred => 'warning',
                    }),
                Tables\Columns\TextColumn::make('enrolled_at')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(EnrollmentStatus::class),
                Tables\Filters\SelectFilter::make('section_id')
                    ->relationship('section', 'name')
                    ->label('Section'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEnrollments::route('/'),
            'create' => Pages\CreateEnrollment::route('/create'),
            'edit' => Pages\EditEnrollment::route('/{record}/edit'),
        ];
    }
}
