<?php

namespace App\Guidance;

/**
 * Three common ways to split the same calories. They are examples, and never a target.
 */
final class ExampleMacros
{
    /** Shares of calories in percent. Carbs take the rest. */
    private const array SPLITS = [
        'moderate' => ['protein' => 30, 'fat' => 35],
        'lower' => ['protein' => 40, 'fat' => 40],
        'higher' => ['protein' => 30, 'fat' => 20],
    ];

    /**
     * @return array<string, Macros> by how much of it is carbs
     */
    public static function for(int $calories): array
    {
        return array_map(function (array $split) use ($calories): Macros {
            $protein = (int) round($calories * $split['protein'] / 100 / 4);
            $fat = (int) round($calories * $split['fat'] / 100 / 9);

            // Rounded up, so that no split falls below the calories, which may be the lowest allowed.
            return new Macros($protein, (int) ceil(($calories - 4 * $protein - 9 * $fat) / 4), $fat);
        }, self::SPLITS);
    }
}
