<?php

use App\Enums\MuscleGroup;
use App\Guidance\MuscleSets;

it('counts a set for the main group and half a set for each helping one', function () {
    $sets = MuscleSets::from([
        ['name' => 'Bench Press', 'main' => MuscleGroup::Chest, 'helping' => [MuscleGroup::Triceps, MuscleGroup::Shoulders], 'sets' => 3],
        ['name' => 'Dip', 'main' => MuscleGroup::Chest, 'helping' => [MuscleGroup::Triceps], 'sets' => 2],
        ['name' => 'Skull Crusher', 'main' => MuscleGroup::Triceps, 'helping' => [], 'sets' => 4],
    ]);

    expect($sets->of(MuscleGroup::Chest))->toBe(5.0)
        ->and($sets->of(MuscleGroup::Triceps))->toBe(4 + 2.5)
        ->and($sets->of(MuscleGroup::Shoulders))->toBe(1.5)
        ->and($sets->of(MuscleGroup::Quads))->toBe(0.0)
        // The most sets first.
        ->and($sets->exercisesOf(MuscleGroup::Triceps))->toBe([
            ['name' => 'Skull Crusher', 'sets' => 4.0, 'isMain' => true],
            ['name' => 'Bench Press', 'sets' => 1.5, 'isMain' => false],
            ['name' => 'Dip', 'sets' => 1.0, 'isMain' => false],
        ])
        ->and($sets->exercisesOf(MuscleGroup::Quads))->toBe([]);
});

it('leaves out an exercise without a group', function () {
    $sets = MuscleSets::from([['name' => 'Something', 'main' => null, 'helping' => [], 'sets' => 9]]);

    foreach (MuscleGroup::cases() as $group) {
        expect($sets->of($group))->toBe(0.0);
    }
});

it('puts a number of sets on the scale', function (float $count, int $step) {
    expect(MuscleSets::step($count))->toBe($step);
})->with([[0, 0], [0.5, 1], [4.5, 1], [5, 2], [9.5, 2], [10, 3], [14.5, 3], [15, 4], [60, 4]]);

it('has the 13 groups of the brief', function () {
    expect(array_map(fn (MuscleGroup $group): string => $group->label(), MuscleGroup::cases()))->toBe([
        'Chest', 'Shoulders', 'Biceps', 'Triceps', 'Forearms', 'Upper back', 'Lats', 'Lower back', 'Abs', 'Glutes',
        'Quads', 'Hamstrings', 'Calves',
    ]);
});
