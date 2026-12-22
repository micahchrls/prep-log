<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'today')->name('dashboard');
    Route::inertia('trends', 'trends')->name('trends');
    Route::inertia('lifts', 'lifts')->name('lifts');
    Route::inertia('body', 'body')->name('body');
    Route::inertia('coach', 'coach')->name('coach');
});

require __DIR__.'/settings.php';
