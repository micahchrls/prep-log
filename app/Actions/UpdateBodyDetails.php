<?php

namespace App\Actions;

use App\Enums\TargetSource;
use App\Guidance\Macros;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateBodyDetails
{
    public function __construct(private SetTarget $setTarget) {}

    /**
     * Save new body details. They count from the next goal on, except that a target below a new calorie floor is raised.
     *
     * @param  array<string, mixed>  $details
     */
    public function handle(User $user, array $details): void
    {
        DB::transaction(function () use ($user, $details): void {
            $user->lockForChange();
            $user->profile->update($details);

            $goal = $user->activeGoal;
            $target = $goal?->currentTarget;
            $floor = $user->profile->calorieFloor();

            if ($goal === null || $target === null || $target->calories >= $floor) {
                return;
            }

            $body = $user->bodyFigures() ?? $user->profile->bodyFigures($goal->starting_weight_kg);

            $this->setTarget->handle(
                $goal,
                Macros::fit($floor, $target->protein, $target->fat, $body->referenceWeightKg()),
                TargetSource::ByHand,
            );
        });
    }
}
