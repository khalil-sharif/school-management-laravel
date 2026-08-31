<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\GradeResource\Pages;
use App\Models\Grade;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GradeResource extends Resource
{
    protected static ?string $model = Grade::class;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 7;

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
                Forms\Components\Select::make('subject_id')
                    ->relationship('subject', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('grade_category_id')
                    ->relationship('gradeCategory', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Category'),
                Forms\Components\TextInput::make('score')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('max_score')
                    ->numeric()
                    ->default(100),
                Forms\Components\TextInput::make('grade_letter')
                    ->maxLength(5),
                Forms\Components\Textarea::make('remarks')
                    ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Subject')
                    ->badge(),
                Tables\Columns\TextColumn::make('gradeCategory.name')
                    ->label('Category')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('score')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('max_score')
                    ->label('Max')
                    ->numeric(),
                Tables\Columns\TextColumn::make('grade_letter')
                    ->label('Grade')
                    ->badge(),
            ])
            ->filters([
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
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGrades::route('/'),
            'create' => Pages\CreateGrade::route('/create'),
            'edit' => Pages\EditGrade::route('/{record}/edit'),
        ];
    }
}
