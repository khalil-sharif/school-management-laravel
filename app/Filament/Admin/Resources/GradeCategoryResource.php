<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\GradeCategoryResource\Pages;
use App\Models\GradeCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GradeCategoryResource extends Resource
{
    protected static ?string $model = GradeCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Academics';

    protected static ?string $navigationLabel = 'Grade Categories';

    protected static ?int $navigationSort = 8;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('weight')
                    ->numeric()
                    ->suffix('%')
                    ->helperText('Weight of this category towards the final grade'),
                Forms\Components\Textarea::make('description')
                    ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('weight')
                    ->suffix('%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->toggleable(),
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
            'index' => Pages\ListGradeCategories::route('/'),
            'create' => Pages\CreateGradeCategory::route('/create'),
            'edit' => Pages\EditGradeCategory::route('/{record}/edit'),
        ];
    }
}
