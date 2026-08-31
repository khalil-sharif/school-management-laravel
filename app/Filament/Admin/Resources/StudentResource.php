<?php

namespace App\Filament\Admin\Resources;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Filament\Admin\Resources\StudentResource\Pages;
use App\Filament\Admin\Resources\StudentResource\RelationManagers;
use App\Models\Student;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'People';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'admission_number';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Profile Photo')
                    ->schema([
                        Forms\Components\FileUpload::make('photo')
                            ->image()
                            ->avatar()
                            ->imageEditor()
                            ->directory('students/photos')
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(['lg' => 1]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Personal Information')
                            ->schema([
                                Forms\Components\TextInput::make('admission_number')
                                    ->required()
                                    ->maxLength(50)
                                    ->unique(ignoreRecord: true),
                                Forms\Components\TextInput::make('name')
                                    ->label('Full Name')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\DatePicker::make('date_of_birth')
                                    ->native(false)
                                    ->maxDate(now()),
                                Forms\Components\Select::make('gender')
                                    ->options(Gender::class),
                                Forms\Components\TextInput::make('blood_group')
                                    ->maxLength(5),
                            ])
                            ->columns(2),

                        Forms\Components\Section::make('Contact & Guardian')
                            ->schema([
                                Forms\Components\TextInput::make('email')
                                    ->email()
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('password')
                                    ->password()
                                    ->revealable()
                                    ->maxLength(255)
                                    ->helperText('Leave blank to keep the current password (default "password" on create).')
                                    ->dehydrated(fn ($state) => filled($state)),
                                Forms\Components\TextInput::make('phone')
                                    ->tel()
                                    ->maxLength(30),
                                Forms\Components\Select::make('guardian_id')
                                    ->relationship('guardian', 'id')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name)
                                    ->searchable()
                                    ->preload()
                                    ->label('Guardian'),
                                Forms\Components\Textarea::make('address')
                                    ->rows(2)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Forms\Components\Section::make('Admission')
                            ->schema([
                                Forms\Components\DatePicker::make('admission_date')
                                    ->native(false)
                                    ->default(now()),
                                Forms\Components\Select::make('status')
                                    ->options(StudentStatus::class)
                                    ->default(StudentStatus::Active->value)
                                    ->required(),
                            ])
                            ->columns(2)
                            ->description('Manage class/section placement from the Enrollments tab after saving.'),
                    ])
                    ->columnSpan(['lg' => 2]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo')
                    ->circular()
                    ->defaultImageUrl(url('/images/placeholder-avatar.png')),
                Tables\Columns\TextColumn::make('admission_number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('section')
                    ->label('Section')
                    ->badge()
                    ->getStateUsing(fn ($record) => $record->currentEnrollment()?->section?->name),
                Tables\Columns\TextColumn::make('gender')
                    ->badge(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (StudentStatus $state): string => match ($state) {
                        StudentStatus::Active => 'success',
                        StudentStatus::Graduated => 'info',
                        StudentStatus::Withdrawn => 'gray',
                        StudentStatus::Suspended => 'danger',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(StudentStatus::class),
                Tables\Filters\SelectFilter::make('gender')
                    ->options(Gender::class),
                Tables\Filters\SelectFilter::make('section')
                    ->label('Section')
                    ->options(fn () => \App\Models\Section::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'],
                        fn (Builder $q, $sectionId) => $q->whereHas('enrollments', fn (Builder $eq) => $eq->where('section_id', $sectionId))
                    )),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('markGraduated')
                        ->label('Mark as Graduated')
                        ->icon('heroicon-o-academic-cap')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => StudentStatus::Graduated->value]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('markActive')
                        ->label('Mark as Active')
                        ->icon('heroicon-o-check-circle')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => StudentStatus::Active->value]))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\EnrollmentsRelationManager::class,
            RelationManagers\GradesRelationManager::class,
            RelationManagers\FeesRelationManager::class,
            RelationManagers\AttendancesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'view' => Pages\ViewStudent::route('/{record}'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['admission_number', 'user.name'];
    }
}
