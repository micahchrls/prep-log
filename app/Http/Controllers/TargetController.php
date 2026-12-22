<?php

namespace App\Http\Controllers;

use App\Actions\SetTarget;
use App\Enums\TargetSource;
use App\Http\Requests\SetTargetRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TargetController extends Controller
{
    /**
     * Set the current goal's target by hand.
     */
    public function store(SetTargetRequest $request, SetTarget $setTarget): RedirectResponse
    {
        DB::transaction(function () use ($request, $setTarget): void {
            $user = $request->user();
            $user->lockForChange();

            $goal = $user->activeGoal()->firstOrFail();
            $macros = $request->macros();
            $floor = $user->profile->calorieFloor();

            if ($macros->calories() < $floor) {
                throw ValidationException::withMessages([
                    'calories' => __('This adds up to :total kcal. The lowest target Prep Log allows is :floor kcal.', [
                        'total' => number_format($macros->calories()),
                        'floor' => number_format($floor),
                    ]),
                ]);
            }

            $setTarget->handle($goal, $macros, TargetSource::ByHand);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Target saved.')]);

        return back();
    }
}
