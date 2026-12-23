<?php

namespace App\Http\Controllers;

use App\Actions\DecideSuggestion;
use App\Actions\RunCheckIn;
use App\Enums\SuggestionDecision;
use App\Models\CheckIn;
use App\Models\User;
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
        $waitEndsOn = $goal?->checkInWaitEndsOn();
        $latest = $goal?->latestCheckIn;

        return Inertia::render('check-in', [
            'goal' => $goal?->only('type'),
            'nextOn' => $goal?->nextCheckInOn()->toDateString(),
            // Before the first one a person can still try, and is told what is missing.
            'canRun' => $goal !== null && ($waitEndsOn === null || $user->profile->today()->gte($waitEndsOn)),
            'fastLoss' => $user->fastLossWarning(),
            'stopCut' => $user->shouldStopCut(),
            // Set right after a check-in that couldn't be judged, which isn't saved.
            'unjudged' => $request->session()->get('unjudgedCheckIn'),
            'latest' => $latest === null ? null : $this->present($latest, $user),
            // Every other judged check-in, of past goals as well.
            'history' => CheckIn::query()
                ->whereRelation('goal', 'user_id', $user->id)
                ->when($latest, fn ($query) => $query->whereKeyNot($latest->id))
                ->with('goal')
                ->latest('date')->latest('id')
                ->get()
                ->map(fn (CheckIn $checkIn): array => $this->present($checkIn, $user)),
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
     * Accept or reject a suggested target.
     */
    public function decide(Request $request, int $check_in, DecideSuggestion $decideSuggestion): RedirectResponse
    {
        $decision = $request->validate(['decision' => ['required', 'string', 'in:accepted,rejected']])['decision'];
        $accepted = $decision === SuggestionDecision::Accepted->value;

        $decideSuggestion->handle($request->user(), $check_in, $accepted);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $accepted ? __('Target changed.') : __('Suggestion rejected. Your target stays the same.'),
        ]);

        return to_route('check-in');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(CheckIn $checkIn, User $user): array
    {
        $suggestion = $checkIn->suggestion();

        return [
            'id' => $checkIn->id,
            'goal' => $checkIn->goal->type,
            'date' => $checkIn->date->toDateString(),
            'result' => $checkIn->result,
            'reasons' => $checkIn->reasons,
            'figures' => $checkIn->figures,
            // The calories at the time, which a suggestion is compared with.
            'before' => $checkIn->figures['target']['calories'] ?? null,
            'suggestion' => $suggestion === null ? null : [
                'calories' => $suggestion->calories(),
                'protein' => $suggestion->protein,
                'carbs' => $suggestion->carbs,
                'fat' => $suggestion->fat,
            ],
            'decision' => $checkIn->decision,
            'decidedOn' => $checkIn->decided_at?->setTimezone($user->profile->timezone)->toDateString(),
        ];
    }
}
