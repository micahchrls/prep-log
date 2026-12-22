<?php

namespace App\Guidance;

use App\Enums\GoalType;

/**
 * What a check-in is judged from. "Last week" is the seven days ending yesterday, and only days on the goal count.
 */
final readonly class CheckInFigures
{
    /**
     * @param  BodyFigures|null  $body  at last week's average weight, or null when that week has too few weigh-ins
     * @param  float|null  $weeklyRate  in percent, or null when either week has too few weigh-ins
     * @param  list<string>  $fallingLifts  names of the key lifts that fell two weeks in a row
     * @param  bool|null  $liftsImproved  whether any key lift improved over four weeks, or null when none can be compared
     * @param  float|null  $waistChangeCm  over the same four weeks, or null without a waist in both halves
     */
    public function __construct(
        public GoalType $goal,
        public int $daysOnGoal,
        public int $weighInsLastWeek,
        public int $weighInsWeekBefore,
        public ?BodyFigures $body,
        public ?float $weeklyRate,
        public float $startingWeightKg,
        public int $daysOnTarget,
        public int $daysWithFood,
        public Macros $target,
        public array $fallingLifts = [],
        public ?bool $liftsImproved = null,
        public ?float $waistChangeCm = null,
    ) {}
}
