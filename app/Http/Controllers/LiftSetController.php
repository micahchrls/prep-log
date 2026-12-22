<?php

namespace App\Http\Controllers;

use App\Http\Requests\Logs\SaveLiftSetRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LiftSetController extends Controller
{
    /**
     * Add one or more equal sets.
     */
    public function store(SaveLiftSetRequest $request): RedirectResponse
    {
        $count = $request->integer('count');

        $request->user()->getConnection()->transaction(
            fn () => $request->user()->liftSets()->createMany(array_fill(0, $count, $request->liftSet())),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('Set saved.|:count sets saved.', $count)]);

        return back();
    }

    /**
     * Update one set.
     */
    public function update(SaveLiftSetRequest $request, string $liftSet): RedirectResponse
    {
        $request->user()->liftSets()->findOrFail($liftSet)->update($request->liftSet());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set saved.')]);

        return back();
    }

    /**
     * Delete one set.
     */
    public function destroy(Request $request, string $liftSet): RedirectResponse
    {
        $request->user()->liftSets()->findOrFail($liftSet)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set deleted.')]);

        return back();
    }
}
