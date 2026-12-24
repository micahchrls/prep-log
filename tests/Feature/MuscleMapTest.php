<?php

use App\Models\Exercise;
use App\Models\Profile;
use App\Models\User;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/** @param  array<string, mixed>  $profile */
function muscleMapPerson(array $profile = []): User
{
    return User::factory()->has(Profile::factory()->state($profile))->create();
}

function logMuscleSets(User $user, string $exercise, string $date, int $sets = 1): void
{
    $id = Exercise::query()->availableTo($user)->where('name', $exercise)->sole()->id;
    foreach (range(1, $sets) as $ignored) {
        $user->liftSets()->create(['date' => $date, 'exercise_id' => $id, 'weight_kg' => 50, 'reps' => 8]);
    }
}

/** @return array<string, mixed> */
function muscleFigures(User $user): array
{
    return test()->actingAs($user)->get(route('body'))->assertOk()->inertiaProps('overview.muscles');
}

/** @return array<string, mixed> */
function muscleGroupOf(User $user, string $group): array
{
    return collect(muscleFigures($user)['groups'])->firstWhere('group', $group);
}

it('shows the sets of every group, with the exercises behind them', function () {
    $user = muscleMapPerson();
    logMuscleSets($user, 'Bench Press', '2026-03-09', 3);
    logMuscleSets($user, 'Skull Crusher', '2026-03-10', 4);

    expect(muscleFigures($user)['groups'])->toHaveCount(13)
        ->and(muscleGroupOf($user, 'triceps'))->toEqual([
            'group' => 'triceps', 'label' => 'Triceps', 'sets' => 5.5, 'step' => 2, 'lastTrained' => '2026-03-10',
            'exercises' => [
                ['name' => 'Skull Crusher', 'sets' => 4, 'isMain' => true],
                ['name' => 'Bench Press', 'sets' => 1.5, 'isMain' => false],
            ],
        ])
        ->and(muscleGroupOf($user, 'quads'))->toEqual([
            'group' => 'quads', 'label' => 'Quads', 'sets' => 0, 'step' => 0, 'lastTrained' => null, 'exercises' => [],
        ]);
});

it('counts today and the six days before, in the person\'s timezone', function (string $timezone, string $date, int $counted) {
    // Noon in UTC is already the 11th in Kiritimati.
    $user = muscleMapPerson(['timezone' => $timezone]);
    logMuscleSets($user, 'Squat', $date);

    expect(muscleGroupOf($user, 'quads'))->toMatchArray(['sets' => $counted, 'lastTrained' => $date]);
})->with([
    ['UTC', '2026-03-10', 1],
    ['UTC', '2026-03-04', 1],
    ['UTC', '2026-03-03', 0],
    ['Pacific/Kiritimati', '2026-03-11', 1],
    ['Pacific/Kiritimati', '2026-03-04', 0],
]);

it('shows a person only their own sets', function () {
    logMuscleSets(muscleMapPerson(), 'Squat', '2026-03-10');

    expect(muscleGroupOf(muscleMapPerson(), 'quads')['sets'])->toBe(0);
});

it('gives every starter exercise a main group, and names no group twice', function () {
    $starters = Exercise::query()->whereNull('user_id')->get();

    expect($starters)->toHaveCount(39);
    foreach ($starters as $exercise) {
        $groups = [$exercise->main_group, ...$exercise->helpingGroups()];
        expect($exercise->main_group)->not->toBeNull($exercise->name)
            ->and(array_unique($groups, SORT_REGULAR))->toHaveCount(count($groups));
    }
});

it('lists the person\'s own exercises, those without a group first', function () {
    $user = muscleMapPerson();
    $user->exercises()->create(['name' => 'Ab Wheel', 'main_group' => 'abs']);
    $user->exercises()->create(['name' => 'Zercher Squat']);
    Exercise::factory()->create(['name' => 'Someone Else\'s']);
    logMuscleSets($user, 'Ab Wheel', '2026-03-10', 2);
    logMuscleSets($user, 'Zercher Squat', '2026-03-10', 3);

    expect(array_map(fn (array $own): array => array_slice($own, 1), muscleFigures($user)['ownExercises']))->toBe([
        ['name' => 'Zercher Squat', 'mainGroup' => null, 'sets' => 3],
        ['name' => 'Ab Wheel', 'mainGroup' => 'abs', 'sets' => 2],
    ])
        ->and(muscleGroupOf($user, 'abs')['sets'])->toBe(2)
        ->and(array_sum(array_column(muscleFigures($user)['groups'], 'sets')))->toBe(2);
});

it('sends no muscle figures to someone tracking only', function (?string $part) {
    $user = muscleMapPerson(['tracking_only' => true]);
    logMuscleSets($user, 'Squat', '2026-03-10');

    $props = $this->actingAs($user)->get(route('body', array_filter(['part' => $part])))->assertOk()->inertiaProps();

    expect(json_encode($props))->not->toContain('muscles')->not->toContain('quads');
})->with([null, 'photos', 'measurements']);
