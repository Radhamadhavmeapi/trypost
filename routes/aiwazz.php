<?php

declare(strict_types=1);

use App\Http\Controllers\App\AiwazzDashboardController;
use App\Http\Middleware\App\EnsureAccountReady;
use App\Http\Middleware\App\EnsureHasWorkspace;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AiWazz Publish routes
|--------------------------------------------------------------------------
|
| Public legal pages, server-rendered so reviewers (Meta, Google) and
| crawlers read the text without JavaScript or a login.
|
*/

Route::view('legal/privacy', 'aiwazz.legal.privacy')->name('aiwazz.legal.privacy');
Route::view('legal/terms', 'aiwazz.legal.terms')->name('aiwazz.legal.terms');
Route::view('legal/data-deletion', 'aiwazz.legal.data-deletion')->name('aiwazz.legal.data-deletion');

// Home dashboard: read-only overview of the current workspace.
Route::middleware(['auth', EnsureAccountReady::class, EnsureHasWorkspace::class])->group(function () {
    Route::get('dashboard', AiwazzDashboardController::class)->name('aiwazz.dashboard');
});
