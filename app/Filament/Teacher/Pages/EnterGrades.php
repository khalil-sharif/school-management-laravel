<?php

namespace App\Filament\Teacher\Pages;

use Filament\Pages\Page;

class EnterGrades extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $navigationLabel = 'Enter Grades';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.teacher.pages.enter-grades';
}
