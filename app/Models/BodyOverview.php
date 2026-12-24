<?php

namespace App\Models;

use App\Actions\StartGoal;
use App\Enums\GoalType;
use App\Guidance\BodyFigures;
use App\Guidance\ExampleMacros;
use App\Guidance\IdealWeight;
use App\Guidance\Macros;
use App\Guidance\MuscularPotential;
use App\Guidance\StartingTarget;

/** What Overview on the Body screen explains about a person. It reads, and nothing here sets a target. */
class BodyOverview
{
    /**
     * @return array<string, mixed>
     */
    public static function for(User $user): array
    {
        $body = $user->bodyFigures();
        $profile = $user->profile;

        return [
            'formula' => $profile->formula,
            'bmi' => $body === null ? null : self::bmi($user, $body),
            'idealWeight' => self::idealWeight(IdealWeight::for($profile->formula, $profile->height_cm)),
            'potential' => self::potential(MuscularPotential::for($profile->formula, $profile->height_cm)),
            'examples' => $body === null ? [] : self::examples($user, $body),
            'muscles' => MuscleMap::for($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function bmi(User $user, BodyFigures $body): array
    {
        $today = $user->profile->today();

        return [
            'value' => $body->shownBmi(),
            'category' => $body->bmiCategory(),
            'weightKg' => round($body->weightKg, 1),
            // Otherwise it is the latest weigh-in.
            'isAverage' => $user->weighInSeries($today->subDays(6))->sevenDayAverage($today) !== null,
            'warning' => StartGoal::refusal(GoalType::Cut, $body) ?? StartGoal::warning(GoalType::Cut, $body),
            'stopCut' => $user->shouldStopCut(),
        ];
    }

    /**
     * @return array{lowest: float, highest: float, formulas: list<array{name: string, kg: float}>}|null
     */
    private static function idealWeight(?IdealWeight $ideal): ?array
    {
        return $ideal === null ? null : [
            'lowest' => round($ideal->lowest(), 1),
            'highest' => round($ideal->highest(), 1),
            'formulas' => array_map(
                fn (string $name, float $kg): array => ['name' => $name, 'kg' => round($kg, 1)],
                array_keys($ideal->kgByFormula),
                array_values($ideal->kgByFormula),
            ),
        ];
    }

    /**
     * @return array{fitsBest: bool, weights: list<array{bodyFat: int, kg: float}>}|null
     */
    private static function potential(?MuscularPotential $potential): ?array
    {
        return $potential === null ? null : [
            'fitsBest' => $potential->fitsBest(),
            'weights' => array_map(
                fn (int $bodyFat, float $kg): array => ['bodyFat' => $bodyFat, 'kg' => round($kg, 1)],
                array_keys($potential->kgByBodyFat),
                array_values($potential->kgByBodyFat),
            ),
        ];
    }

    /**
     * Splits of the calories each goal would start with today. No cut for someone who can't start one.
     *
     * @return list<array{goal: GoalType, calories: int, splits: list<array{name: string, protein: int, carbs: int, fat: int}>}>
     */
    private static function examples(User $user, BodyFigures $body): array
    {
        $ownMaintenance = $user->ownMaintenance($body);
        $goals = array_filter(
            [GoalType::Maintenance, GoalType::Cut, GoalType::Bulk],
            fn (GoalType $goal): bool => StartGoal::refusal($goal, $body) === null,
        );

        return array_values(array_map(function (GoalType $goal) use ($body, $ownMaintenance): array {
            $calories = StartingTarget::for($goal, $body, $ownMaintenance)->macros->calories();
            $splits = ExampleMacros::for($calories);

            return [
                'goal' => $goal,
                'calories' => $calories,
                'splits' => array_map(
                    fn (string $name, Macros $macros): array => [
                        'name' => $name, 'protein' => $macros->protein, 'carbs' => $macros->carbs, 'fat' => $macros->fat,
                    ],
                    array_keys($splits),
                    array_values($splits),
                ),
            ];
        }, $goals));
    }
}
