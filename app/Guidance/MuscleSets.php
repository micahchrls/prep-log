<?php

namespace App\Guidance;

use App\Enums\MuscleGroup;

/**
 * How many sets each muscle group got. A set counts one for the exercise's main group and one half for each that helps.
 *
 * Counting a helping group as one half, and the steps of the scale, are judgement calls. They describe and don't advise.
 */
final readonly class MuscleSets
{
    private const float HELPING_SHARE = 0.5;

    /** The fewest sets for each step of the scale after "none" and "some". */
    private const array STEPS = [5, 10, 15];

    /**
     * @param  array<string, list<array{name: string, sets: float, isMain: bool}>>  $exercisesByGroup
     */
    private function __construct(private array $exercisesByGroup) {}

    /**
     * @param  list<array{name: string, main: MuscleGroup|null, helping: list<MuscleGroup>, sets: int}>  $exercises
     */
    public static function from(array $exercises): self
    {
        $byGroup = [];

        foreach ($exercises as ['name' => $name, 'main' => $main, 'helping' => $helping, 'sets' => $sets]) {
            if ($main !== null) {
                $byGroup[$main->value][] = ['name' => $name, 'sets' => (float) $sets, 'isMain' => true];
            }

            foreach ($helping as $group) {
                $byGroup[$group->value][] = ['name' => $name, 'sets' => $sets * self::HELPING_SHARE, 'isMain' => false];
            }
        }

        return new self($byGroup);
    }

    public function of(MuscleGroup $group): float
    {
        return (float) array_sum(array_column($this->exercisesByGroup[$group->value] ?? [], 'sets'));
    }

    /**
     * What gave a group its sets, the most first.
     *
     * @return list<array{name: string, sets: float, isMain: bool}>
     */
    public function exercisesOf(MuscleGroup $group): array
    {
        $exercises = $this->exercisesByGroup[$group->value] ?? [];
        usort($exercises, fn (array $a, array $b): int => $b['sets'] <=> $a['sets']);

        return $exercises;
    }

    /** From 0 for no sets to 4 for the most. */
    public static function step(float $sets): int
    {
        return $sets > 0 ? 1 + count(array_filter(self::STEPS, fn (int $fewest): bool => $sets >= $fewest)) : 0;
    }
}
