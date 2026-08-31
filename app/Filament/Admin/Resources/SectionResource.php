<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SectionResource\Pages;
use App\Models\Section;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SectionResource extends Resource
{
    protected static ?string $model = Section::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-group';

    protected static ?string $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(50),
                Forms\Components\Select::make('class_room_id')
                    ->relationship('classRoom', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->label('Class'),
                Forms\Components\Select::make('class_teacher_id')
                    ->relationship('classTeacher', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name)
                    ->searchable()
                    ->preload()
                    ->label('Class Teacher'),
                Forms\Components\TextInput::make('capacity')
                    ->numeric(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('classRoom.name')
                    ->label('Class')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('classTeacher.user.name')
                    ->label('Class Teacher')
                    ->getStateUsing(fn ($record) => $record->classTeacher?->user?->name ?? '-'),
                Tables\Columns\TextColumn::make('students_count')
                    ->counts('students')
                    ->label('Students')
                    ->badge(),
                Tables\Columns\TextColumn::make('capacity')
                    ->numeric(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('class_room_id')
                    ->relationship('classRoom', 'name')
                    ->label('Class'),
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
            'index' => Pages\ListSections::route('/'),
            'create' => Pages\CreateSection::route('/create'),
            'edit' => Pages\EditSection::route('/{record}/edit'),
        ];
    }
}
