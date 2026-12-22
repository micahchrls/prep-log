<?php

use App\Enums\CheckInResult;
use App\Enums\GoalType;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Measurement;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-29 12:00:00'));

/**
 * Someone 180 cm tall on 2,000 kcal who weighed in every day, with one average for each of the latest weeks.
 *
 * @param  list<float>  $kgByWeek  latest week first
 */
function personAveraging(array $kgByWeek, GoalType $type, int $daysOnGoal, int $eaten = 2000, string $timezone = 'UTC'): User
{
    $user = User::factory()->has(Profile::factory()->state(['height_cm' => 180, 'timezone' => $timezone]))->create();
    $today = $user->profile->today();
    $goal = Goal::factory()->for($user)->create([
        'type' => $type, 'started_on' => $today->subDays($daysOnGoal), 'starting_weight_kg' => $kgByWeek[0],
    ]);
    Target::factory()->for($goal)->create([
        'effective_on' => $today->subDays($daysOnGoal), 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60,
    ]);

    foreach ($kgByWeek as $week => $kg) {
        foreach (range(1, 7) as $day) {
            $date = $today->subDays($week * 7 + $day);
            WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => $kg]);
            FoodEntry::factory()->for($user)->create(['date' => $date, 'calories' => $eaten, 'protein' => 150]);
        }
    }

    return $user;
}

it('warns about fast loss on any goal, even when no check-in is possible yet', function (GoalType $type) {
    // The week before this goal started counts for the warning.
    $user = personAveraging([79, 80], $type, daysOnGoal: 3);

    $this->actingAs($user)->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('fastLoss.weeklyRate', -1.25)
        ->where('fastLoss.isBelowTarget', false));
})->with(GoalType::cases());

it('tells someone eating below their target to eat up to it', function () {
    $user = personAveraging([79, 80], GoalType::Maintenance, daysOnGoal: 14, eaten: 1500);

    $this->actingAs($user)->get(route('check-in'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('fastLoss.isBelowTarget', true));
});

it('compares last week\'s food with the targets of those days', function (int $newCalories, int $eaten, bool $below) {
    $user = personAveraging([79, 80], GoalType::Maintenance, daysOnGoal: 14, eaten: $eaten);
    Target::factory()->for($user->activeGoal)->create(['effective_on' => '2026-03-29', 'calories' => $newCalories]);

    $this->actingAs($user)->get(route('check-in'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('fastLoss.isBelowTarget', $below));
})->with([
    'raised today' => [2200, 2000, false],
    'lowered today' => [1700, 1800, true],
]);

it('doesn\'t warn about a slower loss', function () {
    $user = personAveraging([79.5, 80], GoalType::Cut, daysOnGoal: 14);

    $this->actingAs($user)->get(route('check-in'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('fastLoss', null));
});

it('follows the person\'s own days near midnight UTC', function (string $timezone, string $now) {
    $this->travelTo($now);
    $user = personAveraging([79, 80], GoalType::Cut, daysOnGoal: 14, timezone: $timezone);
    // Today's weigh-in isn't in the last full week yet.
    WeighIn::factory()->for($user)->create(['date' => $user->profile->today(), 'weight_kg' => 120]);

    $this->actingAs($user)->get(route('check-in'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('fastLoss.weeklyRate', -1.25));
})->with([
    'already tomorrow' => ['Pacific/Auckland', '2026-03-28 23:30:00'],
    'still yesterday' => ['America/Los_Angeles', '2026-03-29 00:30:00'],
]);

it('suggests switching from an unsafe cut in the first 14 days and changes nothing', function () {
    $user = personAveraging([59], GoalType::Cut, daysOnGoal: 7);

    $this->actingAs($user)->post(route('check-ins.store'));

    $goal = $user->activeGoal;
    expect($goal->checkIns()->sole()->result)->toBe(CheckInResult::SwitchGoal)
        ->and($goal->type)->toBe(GoalType::Cut)
        ->and($goal->targets()->count())->toBe(1);

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('latest.result', 'switch_goal')
        ->where('nextOn', '2026-04-05')
        ->where('canRun', false));
});

it('gives the 14-day date after an early switch', function () {
    $user = personAveraging([59], GoalType::Cut, daysOnGoal: 4);

    $this->actingAs($user)->post(route('check-ins.store'));

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page->where('nextOn', '2026-04-08'));
});

it('leaves out a waist from before the goal', function () {
    $user = personAveraging([80, 80, 80], GoalType::Recomp, daysOnGoal: 20);
    foreach (['2026-03-08' => 90, '2026-03-28' => 80] as $date => $cm) {
        Measurement::factory()->for($user)->create(['date' => $date, 'waist_cm' => $cm]);
    }

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->checkIns()->sole()->figures['waistChangeCm'])->toBeNull();
});

it('compares the latest waist of the last two weeks with that of the two before', function (array $waists, CheckInResult $result) {
    $user = personAveraging([80, 80, 80, 80], GoalType::Recomp, daysOnGoal: 28);
    foreach ($waists as $date => $cm) {
        Measurement::factory()->for($user)->create(['date' => $date, 'waist_cm' => $cm]);
    }

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->checkIns()->sole()->result)->toBe($result);
})->with([
    'down 1 cm' => [['2026-03-14' => 86, '2026-03-15' => 85], CheckInResult::Keep],
    'latest of each period' => [['2026-03-02' => 90, '2026-03-14' => 85, '2026-03-15' => 80, '2026-03-28' => 85], CheckInResult::ReviewTraining],
    'today doesn\'t count' => [['2026-03-14' => 86, '2026-03-29' => 80], CheckInResult::ReviewTraining],
]);
