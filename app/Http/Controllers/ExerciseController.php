<?php

namespace App\Http\Controllers;

use App\Http\Requests\Logs\AddExerciseRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ExerciseController extends Controller
{
    /**
     * Add an exercise only this person sees.
     */
    public function store(AddExerciseRequest $request): RedirectResponse
    {
        try {
            $request->user()->exercises()->create($request->validated());
        } catch (UniqueConstraintViolationException) {
            // Another request added it since validation.
            throw ValidationException::withMessages(['name' => __('This exercise is already in your list.')]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Exercise added.')]);

        return back();
    }
}
