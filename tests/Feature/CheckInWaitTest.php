<?php

use App\Enums\GoalType;
use App\Models\CheckIn;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-29 12:00:00'));

/**
 * Someone 180 cm tall who ate the given calories every day and has one average weight for each of the latest weeks.
 *
 * @param  list<float>  $kgByWeek  latest week first
 * @param  list<int>  $weighInsByWeek  how many each of those weeks has
 */
function personByWeek(array $kgByWeek, array $weighInsByWeek = [7, 7, 7, 7, 7], int $eaten = 2000, string $timezone = 'UTC'): User
{
    $user = User::factory()->has(Profile::factory()->state(['height_cm' => 180, 'timezone' => $timezone]))->create();

    foreach ($kgByWeek as $week => $kg) {
        foreach (range(1, 7) as $day) {
            $date = $user->profile->today()->subDays($week * 7 + $day);
            FoodEntry::factory()->for($user)->create(['date' => $date, 'calories' => $eaten, 'protein' => 150]);

            if ($day <= $weighInsByWeek[$week]) {
                WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => $kg]);
            }
        }
    }

    return $user;
}

/** Start a goal five weeks ago on 2,000 kcal. */
function fiveWeeksInto(User $user, GoalType $type = GoalType::Cut): Goal
{
    $startedOn = $user->profile->today()->subDays(35);
    $goal = Goal::factory()->for($user)->create(['type' => $type, 'started_on' => $startedOn, 'starting_weight_kg' => 80]);
    Target::factory()->for($goal)->create(['effective_on' => $startedOn, 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60]);

    return $goal;
}

it('waits 14 days after the later of the last check-in and the last target change', function (string $checkedInOn, ?string $changedOn, string $nextOn) {
    $user = personByWeek([80, 80, 80, 80, 80]);
    $goal = fiveWeeksInto($user);
    CheckIn::factory()->for($goal)->create(['date' => $checkedInOn]);
    if ($changedOn !== null) {
        Target::factory()->for($goal)->create([
            'effective_on' => $changedOn, 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60, 'source' => 'by_hand',
        ]);
    }
    $isOver = $nextOn === '2026-03-29';
    $this->actingAs($user);

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('nextOn', $nextOn)
        ->where('canRun', $isOver));
    $response = $this->post(route('check-ins.store'));

    $isOver ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('check_in');
    expect($goal->checkIns()->count())->toBe($isOver ? 2 : 1);
})->with([
    'day 13 after a check-in' => ['2026-03-16', null, '2026-03-30'],
    'day 14 after a check-in' => ['2026-03-15', null, '2026-03-29'],
    'day 13 after a later change' => ['2026-03-10', '2026-03-16', '2026-03-30'],
    'day 14 after a later change' => ['2026-03-10', '2026-03-15', '2026-03-29'],
    'day 13 after a check-in later than the change' => ['2026-03-16', '2026-03-10', '2026-03-30'],
]);

it('counts the 14 days in the person\'s timezone', function (string $timezone, bool $isOver) {
    // Already 29 March in Auckland, still 28 March in Los Angeles.
    $this->travelTo('2026-03-28 23:30:00');
    $user = personByWeek([80, 80, 80], timezone: $timezone);
    CheckIn::factory()->for(fiveWeeksInto($user))->create(['date' => '2026-03-15']);

    $this->actingAs($user)->get(route('check-in'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('nextOn', '2026-03-29')->where('canRun', $isOver));
})->with([
    'ahead of UTC' => ['Pacific/Auckland', true],
    'behind UTC' => ['America/Los_Angeles', false],
]);

it('still shows both warnings on the first day of the wait', function () {
    // 59 kg is a BMI of 18.2, and 1.7% less than the week before.
    $user = personByWeek([59, 60]);
    CheckIn::factory()->for(fiveWeeksInto($user))->create(['date' => '2026-03-28']);

    $this->actingAs($user)->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('canRun', false)
        ->where('stopCut', true)
        ->where('fastLoss.weeklyRate', -1.67));
});

it('suggests raising the target after two weeks of fast loss', function (array $kgByWeek, array $weighIns, bool $suggests) {
    $user = personByWeek($kgByWeek, $weighIns);
    fiveWeeksInto($user);

    $this->actingAs($user)->get(route('check-in'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('fastLoss.suggestsRaise', $suggests));
})->with([
    'two weeks' => [[78, 79, 80], [7, 7, 7], true],
    'two weeks with 3 weigh-ins each' => [[78, 79, 80], [3, 3, 3], true],
    'one week' => [[79, 80, 80], [7, 7, 7], false],
    'too few weigh-ins in the third week' => [[78, 79, 80], [7, 7, 2], false],
    'no third week' => [[78, 79], [7, 7], false],
]);

it('tells someone who ate below their target to eat up to it instead', function () {
    $user = personByWeek([78, 79, 80], eaten: 1500);
    fiveWeeksInto($user);

    $this->actingAs($user)->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('fastLoss.isBelowTarget', true)
        ->where('fastLoss.suggestsRaise', false));
});

it('suggests a raise to someone who logged no food, as nothing shows they ate too little', function () {
    $user = personByWeek([78, 79, 80]);
    fiveWeeksInto($user);
    $user->foodEntries()->delete();

    $this->actingAs($user)->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('fastLoss.isBelowTarget', false)
        ->where('fastLoss.suggestsRaise', true));
});

it('suggests no raise to someone without a goal, who has no target', function () {
    $this->actingAs(personByWeek([78, 79, 80]))->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('fastLoss.weeklyRate', -1.27)
        ->where('fastLoss.suggestsRaise', false));
});

it('compares full weeks in the person\'s timezone', function (string $timezone, string $now) {
    $this->travelTo($now);
    $user = personByWeek([78, 79, 80], timezone: $timezone);
    fiveWeeksInto($user);
    // Today and the day before the third week don't count.
    WeighIn::factory()->for($user)->create(['date' => $user->profile->today(), 'weight_kg' => 120]);
    WeighIn::factory()->for($user)->create(['date' => $user->profile->today()->subDays(22), 'weight_kg' => 40]);

    $this->actingAs($user)->get(route('check-in'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('fastLoss.suggestsRaise', true));
})->with([
    'already tomorrow' => ['Pacific/Auckland', '2026-03-28 23:30:00'],
    'still yesterday' => ['America/Los_Angeles', '2026-03-29 00:30:00'],
]);

it('judges weeks with 3 weigh-ins, and asks for 5 to 7 when there are fewer', function (int $weighIns, int $saved) {
    $user = personByWeek([80, 80], [$weighIns, $weighIns]);
    $goal = fiveWeeksInto($user);

    $response = $this->actingAs($user)->followingRedirects()->post(route('check-ins.store'));

    expect($goal->checkIns()->count())->toBe($saved);
    if ($saved === 0) {
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unjudged.result', 'needs_data')
            ->where('unjudged.reasons', fn ($reasons): bool => str_contains($reasons->implode(' '), 'at least 3')
                && str_contains($reasons->implode(' '), '5 to 7')));
    }
})->with(['3 a week' => [3, 1], '2 a week' => [2, 0]]);

it('keeps a suggestion waiting when the next check-in can\'t be judged after 14 days', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $checkIn = CheckIn::factory()->for(fiveWeeksInto($user))->suggesting()->create(['date' => '2026-03-15']);

    $this->actingAs($user)->followingRedirects()->post(route('check-ins.store'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('unjudged.result', 'needs_data'));

    expect($checkIn->fresh()->decision)->toBeNull();
});
