<?php

namespace App\Http\Controllers;

use App\Http\Requests\Logs\SaveMeasurementRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MeasurementController extends Controller
{
    /**
     * Save measurements, replacing the record already on its date.
     */
    public function store(SaveMeasurementRequest $request): RedirectResponse
    {
        $request->user()->measurements()->updateOrCreate(
            $request->safe()->only('date'),
            $request->safe()->except('date'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Measurements saved.')]);

        return back();
    }

    /**
     * Update a measurement record. Moving it to a date that already has one replaces that one.
     */
    public function update(SaveMeasurementRequest $request, string $measurement): RedirectResponse
    {
        $measurement = $request->user()->measurements()->findOrFail($measurement);

        DB::transaction(function () use ($request, $measurement): void {
            $request->user()->measurements()
                ->where('date', $request->validated('date'))
                ->whereKeyNot($measurement->id)
                ->delete();

            $measurement->update($request->validated());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Measurements saved.')]);

        return back();
    }

    /**
     * Delete a measurement record.
     */
    public function destroy(Request $request, string $measurement): RedirectResponse
    {
        $request->user()->measurements()->findOrFail($measurement)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Measurements deleted.')]);

        return back();
    }
}
