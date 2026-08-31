<?php

namespace App\Filament\Admin\Resources\StudentResource\RelationManagers;

use App\Enums\FeeStatus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class FeesRelationManager extends RelationManager
{
    protected static string $relationship = 'fees';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('fee_type_id')
                    ->relationship('feeType', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->numeric()
                    ->prefix('$')
                    ->required(),
                Forms\Components\DatePicker::make('due_date')
                    ->native(false),
                Forms\Components\Select::make('status')
                    ->options(FeeStatus::class)
                    ->default(FeeStatus::Pending->value)
                    ->required(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('feeType.name')
                    ->label('Fee Type')
                    ->badge(),
                Tables\Columns\TextColumn::make('amount')
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (FeeStatus $state): string => match ($state) {
                        FeeStatus::Paid => 'success',
                        FeeStatus::Partial => 'warning',
                        FeeStatus::Pending => 'gray',
                        FeeStatus::Overdue => 'danger',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(FeeStatus::class),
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
