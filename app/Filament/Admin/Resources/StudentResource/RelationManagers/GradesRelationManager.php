<?php

namespace App\Filament\Admin\Resources\StudentResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class GradesRelationManager extends RelationManager
{
    protected static string $relationship = 'grades';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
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

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Subject')
                    ->badge(),
                Tables\Columns\TextColumn::make('gradeCategory.name')
                    ->label('Category'),
                Tables\Columns\TextColumn::make('score')
                    ->numeric(),
                Tables\Columns\TextColumn::make('max_score')
                    ->numeric()
                    ->label('Max'),
                Tables\Columns\TextColumn::make('grade_letter')
                    ->badge()
                    ->label('Grade'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('subject_id')
                    ->relationship('subject', 'name')
                    ->label('Subject'),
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
