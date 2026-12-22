<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    /**
     * Show the Today screen.
     */
    public function __invoke(Request $request): Response
    {
        $today = $request->user()->profile->today()->toDateString();

        return Inertia::render('today', [
            'today' => $today,
            'weightToday' => $request->user()->weighIns()->firstWhere('date', $today)?->weight_kg,
        ]);
    }
}
