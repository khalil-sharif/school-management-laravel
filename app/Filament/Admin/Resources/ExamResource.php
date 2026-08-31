<?php

namespace App\Filament\Admin\Resources;

use App\Enums\ExamStatus;
use App\Filament\Admin\Resources\ExamResource\Pages;
use App\Models\Exam;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ExamResource extends Resource
{
    protected static ?string $model = Exam::class;

    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 9;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(150),
                Forms\Components\Select::make('academic_year_id')
                    ->relationship('academicYear', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('subject_id')
                    ->relationship('subject', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\DatePicker::make('exam_date')
                    ->native(false),
                Forms\Components\TimePicker::make('start_time'),
                Forms\Components\TimePicker::make('end_time'),
                Forms\Components\TextInput::make('total_marks')
                    ->numeric()
                    ->default(100),
                Forms\Components\TextInput::make('passing_marks')
                    ->numeric()
                    ->default(40),
                Forms\Components\Select::make('status')
                    ->options(ExamStatus::class)
                    ->default(ExamStatus::Scheduled->value)
                    ->required(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('exam_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Subject')
                    ->badge()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('academicYear.name')
                    ->label('Year')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('exam_date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_marks')
                    ->numeric()
                    ->label('Total'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (ExamStatus $state): string => match ($state) {
                        ExamStatus::Scheduled => 'gray',
                        ExamStatus::InProgress => 'warning',
                        ExamStatus::Completed => 'info',
                        ExamStatus::ResultsPublished => 'success',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(ExamStatus::class),
                Tables\Filters\SelectFilter::make('subject_id')
                    ->relationship('subject', 'name')
                    ->label('Subject'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('publishResults')
                        ->label('Publish Results')
                        ->icon('heroicon-o-megaphone')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => ExamStatus::ResultsPublished->value]))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExams::route('/'),
            'create' => Pages\CreateExam::route('/create'),
            'edit' => Pages\EditExam::route('/{record}/edit'),
        ];
    }
}
