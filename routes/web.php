<?php

use Illuminate\Support\Facades\Route;

// Filament serves the /admin, /teacher, /student, /parent panels
// via their PanelProviders (app/Providers/Filament).
Route::get('/', fn () => redirect('/admin'));
