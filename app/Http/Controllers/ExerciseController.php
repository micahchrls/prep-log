<?php

namespace App\Http\Controllers;

use App\Enums\MuscleGroup;
use App\Http\Requests\Logs\AddExerciseRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    /**
     * Choose which muscle group the person's own exercise mainly trains.
     */
    public function update(Request $request, string $exercise): RedirectResponse
    {
        abort_if($request->user()->profile->tracking_only, 403);

        $exercise = $request->user()->exercises()->findOrFail($exercise);

        $exercise->update($request->validate(['main_group' => ['present', 'nullable', Rule::enum(MuscleGroup::class)]]));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Muscle group saved.')]);

        return back();
    }
}
