<?php

namespace App\Actions;

use App\Enums\TargetSource;
use App\Guidance\Macros;
use App\Models\Goal;
use App\Models\Target;

class SetTarget
{
    /**
     * Give a goal a new target from the person's today. A suggestion that still waits expires.
     *
     * After a move to an earlier timezone the current target can be dated tomorrow. The new one then takes that date,
     * so that it still replaces it.
     */
    public function handle(Goal $goal, Macros $macros, TargetSource $source): Target
    {
        $goal->expireSuggestion();
        $today = $goal->user->profile->today();

        return $goal->targets()->create([
            'calories' => $macros->calories(),
            'protein' => $macros->protein,
            'carbs' => $macros->carbs,
            'fat' => $macros->fat,
            'effective_on' => $today->max($goal->currentTarget->effective_on ?? $today),
            'source' => $source,
        ]);
    }
}
