<?php

use App\Http\Controllers\BodyController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CoachConsentController;
use App\Http\Controllers\CoachController;
use App\Http\Controllers\CoachMessageController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\FoodDraftController;
use App\Http\Controllers\FoodEntryController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\KeyLiftController;
use App\Http\Controllers\LiftsController;
use App\Http\Controllers\LiftSetController;
use App\Http\Controllers\MeasurementController;
use App\Http\Controllers\PhotoReviewConsentController;
use App\Http\Controllers\PhotoReviewController;
use App\Http\Controllers\ProgressPhotoController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\TrendsController;
use App\Http\Controllers\WeighInController;
use App\Http\Controllers\WorkoutDraftController;
use App\Http\Middleware\RequireSetup;
use Illuminate\Support\Facades\Route;

// Longer ids don't fit a database id, and PostgreSQL would answer with an error instead of not found.
Route::pattern('weigh_in', '[0-9]{1,18}');
Route::pattern('food_entry', '[0-9]{1,18}');
Route::pattern('lift_set', '[0-9]{1,18}');
Route::pattern('measurement', '[0-9]{1,18}');
Route::pattern('exercise', '[0-9]{1,18}');
Route::pattern('check_in', '[0-9]{1,18}');
Route::pattern('photo_review', '[0-9]{1,18}');
Route::pattern('photo', '[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}');

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('setup', [SetupController::class, 'create'])->name('setup.create');
    Route::post('setup', [SetupController::class, 'store'])->name('setup.store');

    Route::middleware(RequireSetup::class)->group(function () {
        Route::get('dashboard', TodayController::class)->name('dashboard');
        Route::get('trends', TrendsController::class)->name('trends');
        Route::get('lifts', LiftsController::class)->name('lifts');
        Route::get('body', BodyController::class)->name('body');
        Route::get('coach', CoachController::class)->name('coach');
        Route::post('coach/consent', [CoachConsentController::class, 'store'])->name('coach-consent.store');
        Route::delete('coach/consent', [CoachConsentController::class, 'destroy'])->name('coach-consent.destroy');
        Route::post('coach/messages', [CoachMessageController::class, 'store'])->name('coach-messages.store');
        Route::delete('coach/messages', [CoachMessageController::class, 'destroy'])->name('coach-messages.destroy');

        Route::get('goal', [GoalController::class, 'show'])->name('goal');
        Route::post('goals', [GoalController::class, 'store'])->name('goals.store');
        Route::post('targets', [TargetController::class, 'store'])->name('targets.store');

        Route::get('check-in', [CheckInController::class, 'show'])->name('check-in');
        Route::post('check-ins', [CheckInController::class, 'store'])->name('check-ins.store');
        Route::put('check-ins/{check_in}/decision', [CheckInController::class, 'decide'])->name('check-ins.decide');

        Route::resource('weigh-ins', WeighInController::class)->only(['store', 'update', 'destroy']);
        Route::post('food-drafts', [FoodDraftController::class, 'store'])->name('food-drafts.store');
        Route::post('food-drafts/entries', [FoodDraftController::class, 'save'])->name('food-drafts.save');
        Route::resource('food-entries', FoodEntryController::class)->only(['store', 'update', 'destroy']);
        Route::resource('measurements', MeasurementController::class)->only(['store', 'update', 'destroy']);
        Route::resource('photos', ProgressPhotoController::class)->only(['store', 'show', 'destroy']);
        Route::post('photo-reviews/consent', [PhotoReviewConsentController::class, 'store'])->name('photo-review-consent.store');
        Route::delete('photo-reviews/consent', [PhotoReviewConsentController::class, 'destroy'])->name('photo-review-consent.destroy');
        Route::resource('photo-reviews', PhotoReviewController::class)->only(['store', 'destroy']);
        Route::post('workout-drafts', [WorkoutDraftController::class, 'store'])->name('workout-drafts.store');
        Route::post('workout-drafts/sets', [WorkoutDraftController::class, 'save'])->name('workout-drafts.save');
        Route::resource('lift-sets', LiftSetController::class)->only(['store', 'update', 'destroy']);
        Route::post('exercises', [ExerciseController::class, 'store'])->name('exercises.store');
        Route::post('key-lifts', [KeyLiftController::class, 'store'])->name('key-lifts.store');
        Route::delete('key-lifts/{exercise}', [KeyLiftController::class, 'destroy'])->name('key-lifts.destroy');
    });
});

require __DIR__.'/settings.php';
