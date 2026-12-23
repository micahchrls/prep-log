<?php

namespace App\Models;

use App\Enums\MuscleGroup;
use App\Guidance\MuscleSets;
use Illuminate\Support\Collection;

/** Which muscle groups a person trained in the last 7 days. */
class MuscleMap
{
    /**
     * @return array<string, mixed>
     */
    public static function for(User $user): array
    {
        $today = $user->profile->today();
        /** @var Collection<int, int> $setsById */
        $setsById = $user->liftSets()->whereBetween('date', [$today->subDays(6)->toDateString(), $today->toDateString()])
            ->get(['exercise_id'])->countBy('exercise_id');
        /** @var Collection<int, string> $lastDays */
        $lastDays = $user->liftSets()->toBase()->selectRaw('exercise_id, max(date) as last_day')
            ->groupBy('exercise_id')->pluck('last_day', 'exercise_id');
        $exercises = Exercise::query()->availableTo($user)->orderBy('name')->get();

        $sets = MuscleSets::from(array_values($exercises->whereIn('id', $setsById->keys())
            ->map(fn (Exercise $exercise): array => [
                'name' => $exercise->name,
                'main' => $exercise->main_group,
                'helping' => $exercise->helpingGroups(),
                'sets' => $setsById->get($exercise->id, 0),
            ])->all()));

        return [
            'groups' => array_map(fn (MuscleGroup $group): array => [
                'group' => $group,
                'label' => $group->label(),
                'sets' => $sets->of($group),
                'step' => MuscleSets::step($sets->of($group)),
                // Of all time, unlike the sets. Some databases add a time to it.
                'lastTrained' => $exercises->filter(fn (Exercise $exercise): bool => $exercise->trains($group))
                    ->map(fn (Exercise $exercise): ?string => $lastDays->get($exercise->id))
                    ->filter()->map(fn (string $day): string => substr($day, 0, 10))->max(),
                'exercises' => $sets->exercisesOf($group),
            ], MuscleGroup::cases()),
            // Those without a group first, because the map leaves them out.
            'ownExercises' => array_values($exercises->where('user_id', $user->id)
                ->sortBy(fn (Exercise $exercise): int => $exercise->main_group === null ? 0 : 1)
                ->map(fn (Exercise $exercise): array => [
                    'id' => $exercise->id,
                    'name' => $exercise->name,
                    'mainGroup' => $exercise->main_group,
                    'sets' => $setsById->get($exercise->id, 0),
                ])->all()),
        ];
    }
}
