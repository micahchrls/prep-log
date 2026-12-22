<?php

use App\Http\Controllers\SetupController;
use App\Http\Middleware\RequireSetup;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('setup', [SetupController::class, 'create'])->name('setup.create');
    Route::post('setup', [SetupController::class, 'store'])->name('setup.store');

    Route::middleware(RequireSetup::class)->group(function () {
        Route::inertia('dashboard', 'today')->name('dashboard');
        Route::inertia('trends', 'trends')->name('trends');
        Route::inertia('lifts', 'lifts')->name('lifts');
        Route::inertia('body', 'body')->name('body');
        Route::inertia('coach', 'coach')->name('coach');
    });
});

require __DIR__.'/settings.php';
