<?php

namespace App\Http\Controllers;

use App\Actions\StartGoal;
use App\Enums\GoalType;
use App\Guidance\BodyFigures;
use App\Guidance\OwnMaintenance;
use App\Guidance\StartingTarget;
use App\Http\Requests\StartGoalRequest;
use App\Models\Goal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GoalController extends Controller
{
    /**
     * Show the current goal and its target, the goals to choose from, and past goals.
     */
    public function show(Request $request): Response
    {
        $user = $request->user();

        if ($user->profile->tracking_only) {
            return Inertia::render('goal', ['trackingOnly' => true]);
        }

        $goal = $user->activeGoal;
        $body = $user->bodyFigures();
        $ownMaintenance = $body === null ? null : $user->ownMaintenance($body);

        return Inertia::render('goal', [
            'trackingOnly' => false,
            'goal' => $goal === null ? null : [
                'id' => $goal->id,
                'type' => $goal->type,
                'startedOn' => $goal->started_on->toDateString(),
                'target' => $goal->currentTarget?->only(['calories', 'protein', 'carbs', 'fat', 'workings']),
            ],
            'calorieFloor' => $user->profile->calorieFloor(),
            // Empty until there is a weigh-in to work from.
            'options' => $body === null ? [] : array_map(
                fn (GoalType $type): array => $this->option($type, $body, $ownMaintenance),
                GoalType::cases(),
            ),
            'pastGoals' => $user->goals()->whereNotNull('ended_on')->latest('started_on')->latest('id')->get()
                ->map(fn (Goal $goal): array => [
                    'id' => $goal->id,
                    'type' => $goal->type,
                    'startedOn' => $goal->started_on->toDateString(),
                    'endedOn' => $goal->ended_on?->toDateString(),
                ]),
        ]);
    }

    /**
     * Start a goal, ending the current one.
     */
    public function store(StartGoalRequest $request, StartGoal $startGoal): RedirectResponse
    {
        $startGoal->handle($request->user(), $request->enum('type', GoalType::class));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Goal started.')]);

        return to_route('goal');
    }

    /**
     * What a goal would give this person today.
     *
     * @return array<string, mixed>
     */
    private function option(GoalType $type, BodyFigures $body, ?OwnMaintenance $ownMaintenance): array
    {
        $target = StartingTarget::for($type, $body, $ownMaintenance);

        return [
            'type' => $type,
            'refusal' => StartGoal::refusal($type, $body),
            'warning' => StartGoal::warning($type, $body),
            'calories' => $target->macros->calories(),
            'protein' => $target->macros->protein,
            'carbs' => $target->macros->carbs,
            'fat' => $target->macros->fat,
            'workings' => $target->workings(),
        ];
    }
}
