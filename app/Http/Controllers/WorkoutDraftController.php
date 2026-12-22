<?php

namespace App\Http\Controllers;

use App\Coach\CoachUnavailable;
use App\Coach\DraftWorkout;
use App\Http\Requests\Logs\SaveWorkoutDraftRequest;
use App\Models\ExerciseList;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class WorkoutDraftController extends Controller
{
    /**
     * Turn a typed workout into a draft. Nothing is saved.
     */
    public function store(Request $request, DraftWorkout $draftWorkout): JsonResponse
    {
        $text = $request->validate(['text' => ['required', 'string', 'max:2000']])['text'];

        try {
            return response()->json($draftWorkout->handle($request->user(), $text));
        } catch (CoachUnavailable $exception) {
            throw ValidationException::withMessages(['text' => $exception->getMessage()]);
        }
    }

    /**
     * Save the sets the person confirmed and create their new exercises, all or none.
     */
    public function save(SaveWorkoutDraftRequest $request): RedirectResponse
    {
        ['date' => $date, 'lines' => $lines] = $request->validated();

        try {
            DB::transaction(fn () => $this->saveLines($request->user(), $date, $lines));
        } catch (UniqueConstraintViolationException) {
            // Another request added one of the exercises since validation. The next try finds it.
            throw ValidationException::withMessages(['lines' => __('Your exercise list just changed. Save again.')]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workout saved.')]);

        return back();
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function saveLines(User $user, string $date, array $lines): void
    {
        $exercises = ExerciseList::for($user);

        foreach ($lines as $line) {
            $exercise = $exercises->find($line['exercise']) ?? $exercises->add($user->exercises()->create([
                'name' => $exercises->tidy($line['exercise']),
                'is_bodyweight' => $line['is_bodyweight'],
            ]));

            $user->liftSets()->createMany(array_fill(0, (int) $line['count'], [
                'exercise_id' => $exercise->id,
                'date' => $date,
                'weight_kg' => $line['weight_kg'],
                'reps' => $line['reps'],
                'rpe' => $line['rpe'] ?? null,
            ]));
        }
    }
}
