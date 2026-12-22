<?php

namespace App\Actions;

use App\Enums\GoalType;
use App\Enums\TargetSource;
use App\Guidance\BodyFigures;
use App\Guidance\StartingTarget;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartGoal
{
    /**
     * Why this person can't start this goal, or null when they can.
     */
    public static function refusal(GoalType $type, BodyFigures $body): ?string
    {
        return $type === GoalType::Cut && $body->isUnderweight()
            ? 'Your average weight gives a BMI below 18.5, so a cut isn\'t safe for you. Choose another goal.'
            : null;
    }

    /**
     * What this person should think about before starting this goal, or null. They can still start it.
     */
    public static function warning(GoalType $type, BodyFigures $body): ?string
    {
        return $type === GoalType::Cut && $body->isNearUnderweight()
            ? 'Your weight is close to the underweight range, so a cut may not be good for you. Consider maintenance, recomp or strength instead. If your periods have stopped, you keep getting injured, or you\'re always tired, don\'t cut, and see a doctor.'
            : null;
    }

    /**
     * End the current goal and start a new one, with its target from today.
     *
     * @throws ValidationException
     */
    public function handle(User $user, GoalType $type): Goal
    {
        return DB::transaction(function () use ($user, $type): Goal {
            $user->lockForChange();
            abort_if($user->profile->tracking_only, 403);

            $body = $user->bodyFigures()
                ?? throw ValidationException::withMessages(['type' => __('Log your weight on Today first.')]);

            if ($refusal = self::refusal($type, $body)) {
                throw ValidationException::withMessages(['type' => $refusal]);
            }

            $today = $user->profile->today();
            $target = StartingTarget::for($type, $body, $user->ownMaintenance($body));

            $user->activeGoal()->first()?->expireSuggestion();
            $user->activeGoal()->update(['ended_on' => $today->toDateString()]);

            $goal = $user->goals()->create([
                'type' => $type,
                'started_on' => $today,
                'starting_weight_kg' => $body->weightKg,
            ]);

            $goal->targets()->create([
                'calories' => $target->macros->calories(),
                'protein' => $target->macros->protein,
                'carbs' => $target->macros->carbs,
                'fat' => $target->macros->fat,
                'effective_on' => $today,
                'source' => TargetSource::Start,
                'workings' => $target->workings(),
            ]);

            return $goal;
        });
    }
}
