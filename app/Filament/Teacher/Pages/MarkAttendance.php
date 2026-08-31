<?php

namespace App\Filament\Teacher\Pages;

use Filament\Pages\Page;

class MarkAttendance extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationLabel = 'Mark Attendance';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.teacher.pages.mark-attendance';
}
