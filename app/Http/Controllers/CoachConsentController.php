<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CoachConsentController extends Controller
{
    /**
     * Agree to share data with the coach.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->user()->profile->update(['coach_consented_at' => now()]);

        return to_route('coach');
    }

    /**
     * Withdraw that consent. Nothing more is sent from then on.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->profile->update(['coach_consented_at' => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The coach is off. Nothing more is sent.')]);

        return to_route('coach');
    }
}
