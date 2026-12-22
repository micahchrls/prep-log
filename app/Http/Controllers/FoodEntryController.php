<?php

namespace App\Http\Controllers;

use App\Http\Requests\Logs\SaveFoodEntryRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FoodEntryController extends Controller
{
    /**
     * Add a food entry.
     */
    public function store(SaveFoodEntryRequest $request): RedirectResponse
    {
        $request->user()->foodEntries()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Food saved.')]);

        return back();
    }

    /**
     * Update a food entry.
     */
    public function update(SaveFoodEntryRequest $request, string $foodEntry): RedirectResponse
    {
        $request->user()->foodEntries()->findOrFail($foodEntry)->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Food saved.')]);

        return back();
    }

    /**
     * Delete a food entry.
     */
    public function destroy(Request $request, string $foodEntry): RedirectResponse
    {
        $request->user()->foodEntries()->findOrFail($foodEntry)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Food deleted.')]);

        return back();
    }
}
