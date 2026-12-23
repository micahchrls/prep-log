<?php

namespace App\Guidance;

use App\Enums\GoalType;

/**
 * One line that puts the weekly rate next to what the goal aims for. It judges nothing: that is the check-in's job.
 */
final class WeightPace
{
    /**
     * @param  float|null  $weeklyRate  in percent, null when there are too few weigh-ins
     */
    public static function describe(?float $weeklyRate, ?GoalType $goal, ?float $startingWeightKg): ?string
    {
        if ($weeklyRate === null) {
            return null;
        }

        $percent = round(abs($weeklyRate), 2);
        $rate = $percent === 0.0
            ? 'Your average is steady.'
            : sprintf('%s %s%% a week.', $weeklyRate < 0 ? 'Falling' : 'Rising', $percent);

        return $goal === null ? $rate : $rate.' '.self::aim($goal, (float) $startingWeightKg);
    }

    private static function aim(GoalType $goal, float $startingWeightKg): string
    {
        $rates = Rules::WEEKLY_RATES;
        $range = sprintf('aims to stay within %s%% of %s kg.', Rules::WEIGHT_RANGE * 100, round($startingWeightKg, 1));

        return match ($goal) {
            GoalType::Cut => sprintf('A cut aims to lose %s%% to %s%%.', abs($rates['cut']['highest']), abs($rates['cut']['lowest'])),
            GoalType::Bulk => sprintf('A bulk aims to gain %s%% to %s%%.', $rates['bulk']['lowest'], $rates['bulk']['highest']),
            GoalType::Strength => sprintf('A strength goal aims to gain up to %s%%.', $rates['strength']['highest']),
            GoalType::Recomp => "A recomp {$range}",
            GoalType::Maintenance => "Maintenance {$range}",
        };
    }
}
