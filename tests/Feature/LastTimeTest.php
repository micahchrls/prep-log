<?php

use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\Profile;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->travelTo('2026-03-10 12:00:00');
    $this->user = User::factory()->has(Profile::factory())->create();
    $this->bench = Exercise::query()->firstWhere('name', 'Bench Press');
});

/** Log sets of an exercise on a day, given as [weight, reps]. */
$log = function (User $user, Exercise $exercise, string $date, array ...$sets): void {
    foreach ($sets as [$weight, $reps]) {
        LiftSet::factory()->for($user)->for($exercise)->create(['date' => $date, 'weight_kg' => $weight, 'reps' => $reps]);
    }
};

/** What the Lifts screen sends as last times. */
$lastTimes = fn (User $user, ?string $date = null): ?array => test()->actingAs($user)
    ->get(route('lifts', array_filter(['date' => $date])))
    ->assertOk()
    ->inertiaProps('lastTimes');

it('finds the latest day before the chosen one', function (?string $chosen, ?string $expected) use ($log, $lastTimes) {
    $log($this->user, $this->bench, '2026-03-01', [70, 5]);
    $log($this->user, $this->bench, '2026-03-05', [72.5, 5]);
    $log($this->user, $this->bench, '2026-03-10', [75, 5]);

    expect($lastTimes($this->user, $chosen)[0]['date'] ?? null)->toBe($expected);
})->with([
    'today, which has sets itself' => [null, '2026-03-05'],
    'a past day with sets of its own' => ['2026-03-05', '2026-03-01'],
    'a day between two others' => ['2026-03-04', '2026-03-01'],
    'the first day' => ['2026-03-01', null],
]);

it('never uses another person\'s sets', function () use ($log, $lastTimes) {
    $log($this->user, $this->bench, '2026-03-01', [70, 5]);
    // On the same day as mine, and later.
    $other = User::factory()->has(Profile::factory())->create();
    $log($other, $this->bench, '2026-03-01', [120, 3]);
    $log($other, $this->bench, '2026-03-08', [125, 3]);

    expect($lastTimes($this->user))->toEqual([[
        'exerciseId' => $this->bench->id, 'date' => '2026-03-01', 'summary' => '70 kg × 5', 'weightKg' => 70, 'reps' => 5,
    ]]);
});

it('shows every set of last time and starts from the last one', function (array $sets, string $summary, float $kg, int $reps) use ($log, $lastTimes) {
    $log($this->user, $this->bench, '2026-03-05', ...$sets);

    expect($lastTimes($this->user)[0])->toMatchArray(['summary' => $summary])
        ->weightKg->toEqual($kg)
        ->reps->toBe($reps);
})->with([
    'one set' => [[[70.4, 5]], '70.4 kg × 5', 70.4, 5],
    'equal sets' => [[[70.4, 5], [70.4, 5], [70.4, 5]], '3 sets of 70.4 kg × 5', 70.4, 5],
    'different sets' => [[[60, 8], [70, 5], [70, 5], [60, 10]], '60 kg × 8, 2 sets of 70 kg × 5, 60 kg × 10', 60, 10],
]);

it('reads bodyweight sets with what was added', function (float $added, string $summary) use ($log, $lastTimes) {
    $pullUp = Exercise::factory()->for($this->user)->create(['is_bodyweight' => true]);
    $log($this->user, $pullUp, '2026-03-05', [$added, 6]);

    expect($lastTimes($this->user)[0]['summary'])->toBe($summary);
})->with([[10, 'Body weight + 10 kg × 6'], [0, 'Body weight × 6']]);

it('keeps the last time of each exercise apart', function () use ($log, $lastTimes) {
    $squat = Exercise::factory()->for($this->user)->create();
    $log($this->user, $this->bench, '2026-03-01', [70, 5]);
    $log($this->user, $squat, '2026-03-05', [100, 5]);
    // The day of the squats isn't the latest one for bench press.
    $log($this->user, $squat, '2026-03-01', [90, 5]);

    expect(collect($lastTimes($this->user))->pluck('summary', 'exerciseId')->all())
        ->toEqual([$this->bench->id => '70 kg × 5', $squat->id => '100 kg × 5']);
});

it('has nothing for someone without sets', function () use ($lastTimes) {
    expect($lastTimes($this->user))->toBe([]);
});

it('saves nothing when the screen opens', function () use ($log) {
    $log($this->user, $this->bench, '2026-03-05', [70, 5]);

    $this->actingAs($this->user)->get(route('lifts'))->assertInertia(fn (AssertableInertia $page) => $page->where('sets', []));

    expect($this->user->liftSets()->count())->toBe(1);
});
