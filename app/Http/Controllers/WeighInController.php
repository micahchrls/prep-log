<?php

namespace App\Http\Controllers;

use App\Http\Requests\Logs\SaveWeighInRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class WeighInController extends Controller
{
    /**
     * Save a weigh-in, replacing the one already on its date.
     */
    public function store(SaveWeighInRequest $request): RedirectResponse
    {
        $request->user()->weighIns()->updateOrCreate(
            $request->safe()->only('date'),
            $request->safe()->only('weight_kg'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Weigh-in saved.')]);

        return back();
    }

    /**
     * Update a weigh-in. Moving it to a date that already has one replaces that one.
     */
    public function update(SaveWeighInRequest $request, string $weighIn): RedirectResponse
    {
        $weighIn = $request->user()->weighIns()->findOrFail($weighIn);

        DB::transaction(function () use ($request, $weighIn): void {
            $request->user()->weighIns()
                ->where('date', $request->validated('date'))
                ->whereKeyNot($weighIn->id)
                ->delete();

            $weighIn->update($request->validated());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Weigh-in saved.')]);

        return back();
    }

    /**
     * Delete a weigh-in.
     */
    public function destroy(Request $request, string $weighIn): RedirectResponse
    {
        $request->user()->weighIns()->findOrFail($weighIn)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Weigh-in deleted.')]);

        return back();
    }
}
