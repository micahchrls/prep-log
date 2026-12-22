<?php

namespace App\Http\Controllers;

use App\Coach\CoachUnavailable;
use App\Coach\DraftFood;
use App\Http\Requests\Logs\SaveFoodDraftRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class FoodDraftController extends Controller
{
    /**
     * Turn typed food into a draft. Nothing is saved.
     */
    public function store(Request $request, DraftFood $draftFood): JsonResponse
    {
        $text = $request->validate(['text' => ['required', 'string', 'max:2000']])['text'];

        try {
            return response()->json($draftFood->handle($request->user(), $text));
        } catch (CoachUnavailable $exception) {
            throw ValidationException::withMessages(['text' => $exception->getMessage()]);
        }
    }

    /**
     * Save the lines the person confirmed, all or none. Their figures came from the coach, so they count as estimates.
     */
    public function save(SaveFoodDraftRequest $request): RedirectResponse
    {
        ['date' => $date, 'lines' => $lines] = $request->validated();

        DB::transaction(function () use ($request, $date, $lines): void {
            foreach ($lines as $line) {
                $request->user()->foodEntries()->create([...$line, 'date' => $date, 'is_estimate' => true]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Food saved.')]);

        return back();
    }
}
