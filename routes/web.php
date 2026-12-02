<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

/**
 * The site root has no page of its own: guests go to the app login, signed in users to their tenant.
 */
Route::get('/', fn () => redirect()->route(auth()->check() ? 'filament.app.tenant' : 'filament.app.auth.login'))
    ->name('home');

Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');
