<?php

namespace App\Guidance;

use Carbon\CarbonImmutable;

/**
 * Every target a person has had, to judge each day by the one it had then.
 */
final readonly class TargetHistory
{
    /**
     * Goals come oldest first, and so do their targets. "Until" is the first day a goal no longer applies.
     *
     * @param  list<array{from: string, until: string|null, targets: list<array{from: string, macros: Macros}>}>  $goals
     */
    public function __construct(private array $goals) {}

    /**
     * The target in force on a day, or null when there was none.
     */
    public function on(CarbonImmutable $day): ?Macros
    {
        $date = $day->toDateString();
        $goal = array_find(
            array_reverse($this->goals),
            fn (array $goal): bool => $goal['from'] <= $date && ($goal['until'] === null || $date < $goal['until']),
        );

        return array_find(
            array_reverse($goal['targets'] ?? []),
            fn (array $target): bool => $target['from'] <= $date,
        )['macros'] ?? null;
    }
}
