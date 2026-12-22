<?php

namespace App\Http\Controllers;

use App\Actions\RunCheckIn;
use App\Models\CheckIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckInController extends Controller
{
    /**
     * Show when the next check-in can be judged and what the last one found.
     */
    public function show(Request $request): Response
    {
        $user = $request->user();
        abort_if($user->profile->tracking_only, 403);

        $goal = $user->activeGoal;
        $nextOn = $goal?->nextCheckInOn();
        $latest = $goal?->latestCheckIn;

        return Inertia::render('check-in', [
            'goal' => $goal?->only('type'),
            'nextOn' => $nextOn?->toDateString(),
            // Before the first one a person can still try, and is told what is missing.
            'canRun' => $goal !== null && ($latest === null || $user->profile->today()->gte($nextOn)),
            // Set right after a check-in that couldn't be judged, which isn't saved.
            'unjudged' => $request->session()->get('unjudgedCheckIn'),
            'latest' => $latest === null ? null : $this->present($latest),
        ]);
    }

    /**
     * Run a check-in.
     */
    public function store(Request $request, RunCheckIn $runCheckIn): RedirectResponse
    {
        $outcome = $runCheckIn->handle($request->user());

        return $outcome->result->isJudged()
            ? to_route('check-in')
            : to_route('check-in')->with('unjudgedCheckIn', [
                'result' => $outcome->result->value,
                'reasons' => $outcome->reasons,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(CheckIn $checkIn): array
    {
        $suggestion = $checkIn->suggestion();

        return [
            'id' => $checkIn->id,
            'date' => $checkIn->date->toDateString(),
            'result' => $checkIn->result,
            'reasons' => $checkIn->reasons,
            'figures' => $checkIn->figures,
            'suggestion' => $suggestion === null ? null : [
                'calories' => $suggestion->calories(),
                'protein' => $suggestion->protein,
                'carbs' => $suggestion->carbs,
                'fat' => $suggestion->fat,
            ],
        ];
    }
}
