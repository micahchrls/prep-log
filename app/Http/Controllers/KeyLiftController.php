<?php

namespace App\Http\Controllers;

use App\Concerns\LiftValidationRules;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class KeyLiftController extends Controller
{
    use LiftValidationRules;

    /**
     * Choose an exercise as a key lift.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $exerciseId = (int) $request->validate(
            ['exercise_id' => $this->exerciseRules($user)],
            attributes: ['exercise_id' => __('exercise')],
        )['exercise_id'];

        DB::transaction(function () use ($user, $exerciseId): void {
            $user->lockForChange();

            if ($user->keyLifts()->whereKeyNot($exerciseId)->count() >= User::MAX_KEY_LIFTS) {
                throw ValidationException::withMessages([
                    'exercise_id' => __('You can have :count key lifts. Remove one first.', ['count' => User::MAX_KEY_LIFTS]),
                ]);
            }

            $user->keyLifts()->syncWithoutDetaching([$exerciseId]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Key lift added.')]);

        return back();
    }

    /**
     * Stop using an exercise as a key lift. Its sets stay.
     */
    public function destroy(Request $request, string $exercise): RedirectResponse
    {
        abort_if($request->user()->keyLifts()->detach($exercise) === 0, 404);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Key lift removed.')]);

        return back();
    }
}
