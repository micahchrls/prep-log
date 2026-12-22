<?php

use App\Enums\CheckInResult;
use App\Enums\GoalType;
use App\Models\CheckIn;
use App\Models\Exercise;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\LiftSet;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-29 12:00:00'));

/**
 * Someone 180 cm tall whose logs are complete since their goal started, on 2,000 kcal and 150 g protein.
 *
 * Weight moves in a straight line by the given kg a day and reaches 80 kg yesterday.
 *
 * @param  array<string, mixed>  $profile
 */
function personToJudge(GoalType $type = GoalType::Cut, int $daysOnGoal = 21, float $kgPerDay = 0.0, array $profile = []): User
{
    $user = User::factory()->has(Profile::factory()->state(['height_cm' => 180, ...$profile]))->create();
    $today = $user->profile->today();
    $goal = Goal::factory()->for($user)->create([
        'type' => $type, 'started_on' => $today->subDays($daysOnGoal), 'starting_weight_kg' => 80,
    ]);
    Target::factory()->for($goal)->create([
        'effective_on' => $today->subDays($daysOnGoal), 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60,
    ]);

    foreach (range(1, $daysOnGoal) as $daysAgo) {
        WeighIn::factory()->for($user)->create([
            'date' => $today->subDays($daysAgo), 'weight_kg' => round(80 - $kgPerDay * ($daysAgo - 1), 2),
        ]);
        FoodEntry::factory()->for($user)->create(['date' => $today->subDays($daysAgo), 'calories' => 2000, 'protein' => 150]);
    }

    return $user;
}

it('saves a judged check-in with its figures, reasons and suggestion', function () {
    $user = personToJudge();

    $this->actingAs($user)->post(route('check-ins.store'))->assertRedirect(route('check-in'));

    $checkIn = $user->activeGoal->checkIns()->sole();
    expect($checkIn->date->toDateString())->toBe('2026-03-29')
        ->and($checkIn->result)->toBe(CheckInResult::Lower)
        ->and($checkIn->figures['weeklyRate'])->toEqual(0)
        ->and($checkIn->figures['lastWeekKg'])->toEqual(80)
        ->and($checkIn->figures['target']['calories'])->toBe(2000)
        ->and($checkIn->reasons)->not->toBeEmpty()
        ->and($checkIn->calories)->toBe(1968)
        ->and($checkIn->protein)->toBe(150);

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('latest.result', 'lower')
        ->where('latest.suggestion.calories', 1968)
        ->where('nextOn', '2026-04-12'));
});

it('changes no target by itself', function () {
    $user = personToJudge();

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->targets()->count())->toBe(1);
});

it('says what is missing, saves nothing and can be tried again the same day', function () {
    $user = personToJudge();
    $weighIn = $user->weighIns()->whereIn('date', ['2026-03-24', '2026-03-25', '2026-03-26', '2026-03-27', '2026-03-28']);
    $weighIn->delete();
    $this->actingAs($user);

    $this->followingRedirects()->post(route('check-ins.store'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('unjudged.result', 'needs_data')
        ->has('unjudged.reasons.0'));
    $this->assertDatabaseEmpty('check_ins');

    WeighIn::factory()->for($user)->create(['date' => '2026-03-28', 'weight_kg' => 80]);
    $this->post(route('check-ins.store'));
    $this->assertDatabaseCount('check_ins', 1);
});

it('is too early until 14 days after the goal starts', function (int $days, bool $judged) {
    $user = personToJudge(daysOnGoal: $days);
    $this->actingAs($user);

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('nextOn', $user->activeGoal->started_on->addDays(14)->toDateString()));
    $this->post(route('check-ins.store'));

    $this->assertDatabaseCount('check_ins', $judged ? 1 : 0);
})->with(['day 13' => [13, false], 'day 14' => [14, true]]);

it('waits 14 days after the last judged check-in', function (string $lastJudged, bool $judged) {
    $user = personToJudge(daysOnGoal: 28);
    CheckIn::factory()->for($user->activeGoal)->create(['date' => $lastJudged]);

    $this->actingAs($user)->post(route('check-ins.store'));

    $this->assertDatabaseCount('check_ins', $judged ? 2 : 1);
})->with(['6 days ago' => ['2026-03-23', false], '14 days ago' => ['2026-03-15', true]]);

it('waits 14 days after a later target change', function (string $changedOn, string $nextOn) {
    $user = personToJudge(daysOnGoal: 28);
    CheckIn::factory()->for($user->activeGoal)->create(['date' => '2026-03-09']);
    Target::factory()->for($user->activeGoal)->create([
        'effective_on' => $changedOn, 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60, 'source' => 'by_hand',
    ]);
    $this->actingAs($user);

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page->where('nextOn', $nextOn));
    $this->post(route('check-ins.store'));

    $this->assertDatabaseCount('check_ins', $nextOn <= '2026-03-29' ? 2 : 1);
})->with([
    'changed 6 days ago' => ['2026-03-23', '2026-04-06'],
    'changed 14 days ago' => ['2026-03-15', '2026-03-29'],
]);

it('counts only weigh-ins since the goal started', function () {
    // Steady on this goal. Two weeks before it, the person was 10 kg heavier.
    $user = personToJudge(GoalType::Maintenance, daysOnGoal: 14);
    foreach (range(15, 21) as $daysAgo) {
        WeighIn::factory()->for($user)->create(['date' => CarbonImmutable::parse('2026-03-29')->subDays($daysAgo), 'weight_kg' => 90]);
    }

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->checkIns()->sole()->figures['weeklyRate'])->toEqual(0);
});

it('judges each day by the target it had', function () {
    $user = personToJudge();
    // Eating 2,000 kcal was on target until yesterday, when the target became far lower.
    Target::factory()->for($user->activeGoal)->create([
        'effective_on' => '2026-03-28', 'calories' => 1600, 'protein' => 150, 'carbs' => 115, 'fat' => 60, 'source' => 'by_hand',
    ]);

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->checkIns()->sole()->figures['daysOnTarget'])->toBe(6);
});

it('uses the person\'s key lifts', function () {
    // Losing 0.75% a week, so only the lifts call for a change.
    $user = personToJudge(kgPerDay: -0.0857);
    foreach (['Squat', 'Deadlift'] as $name) {
        $exercise = Exercise::query()->firstWhere('name', $name);
        $user->keyLifts()->attach($exercise);
        foreach (['2026-03-10' => 120, '2026-03-17' => 115, '2026-03-24' => 110] as $date => $kg) {
            LiftSet::factory()->for($user)->for($exercise)->create(['date' => $date, 'weight_kg' => $kg]);
        }
    }

    $this->actingAs($user)->post(route('check-ins.store'));

    $checkIn = $user->activeGoal->checkIns()->sole();
    expect($checkIn->result)->toBe(CheckInResult::Raise)
        ->and(implode(' ', $checkIn->reasons))->toContain('Squat', 'Deadlift');
});

it('notices flat lifts on a strength goal', function (int $daysOnGoal, CheckInResult $result) {
    $user = personToJudge(GoalType::Strength, daysOnGoal: $daysOnGoal);
    $exercise = Exercise::query()->firstWhere('name', 'Squat');
    $user->keyLifts()->attach($exercise);
    foreach (['2026-03-10', '2026-03-24'] as $date) {
        LiftSet::factory()->for($user)->for($exercise)->create(['date' => $date, 'weight_kg' => 100]);
    }

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->checkIns()->sole()->result)->toBe($result);
})->with([
    'flat' => [28, CheckInResult::Raise],
    'too soon on this goal' => [27, CheckInResult::Keep],
]);

it('leaves out sets from before the goal', function () {
    $user = personToJudge(daysOnGoal: 16, kgPerDay: -0.0857);
    $exercise = Exercise::query()->firstWhere('name', 'Squat');
    $user->keyLifts()->attach($exercise);
    // The goal started on 13 March.
    foreach (['2026-03-12' => 120, '2026-03-13' => 100] as $date => $kg) {
        LiftSet::factory()->for($user)->for($exercise)->create(['date' => $date, 'weight_kg' => $kg, 'reps' => 1]);
    }

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->checkIns()->sole()->figures['lifts'][0]['weeklyBests'][2])->toEqual(100);
});

it('offers a check-in only once the wait is over', function (string $lastJudged, bool $canRun) {
    $user = personToJudge(daysOnGoal: 28);
    CheckIn::factory()->for($user->activeGoal)->create(['date' => $lastJudged]);

    $this->actingAs($user)->get(route('check-in'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canRun', $canRun));
})->with(['6 days ago' => ['2026-03-23', false], '14 days ago' => ['2026-03-15', true]]);

it('keeps a saved check-in when its logs change', function () {
    $user = personToJudge();
    $this->actingAs($user)->post(route('check-ins.store'));
    $before = $user->activeGoal->checkIns()->sole()->toArray();

    $user->weighIns()->update(['weight_kg' => 70]);
    $user->foodEntries()->delete();

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('latest.reasons', $before['reasons']));
    expect($user->activeGoal->checkIns()->sole()->toArray())->toBe($before);
});

it('can\'t be opened or run by someone tracking only', function () {
    $user = personToJudge(profile: ['tracking_only' => true]);
    $this->actingAs($user);

    $this->get(route('check-in'))->assertForbidden();
    $this->post(route('check-ins.store'))->assertForbidden();
    $this->assertDatabaseEmpty('check_ins');
});

it('asks for a goal first', function () {
    $this->actingAs(User::factory()->has(Profile::factory())->create());

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page->where('goal', null));
    $this->post(route('check-ins.store'))->assertNotFound();
});

it('dates a check-in in the person\'s timezone', function (string $timezone, string $today) {
    $this->travelTo('2026-03-28 23:30:00');
    $user = personToJudge(profile: ['timezone' => $timezone]);

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->checkIns()->sole()->date->toDateString())->toBe($today);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-29'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-28'],
]);

it('deletes check-ins with the account', function () {
    $user = personToJudge();
    $this->actingAs($user)->post(route('check-ins.store'));
    $someoneElses = CheckIn::factory()->create();

    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    expect(CheckIn::query()->pluck('id')->all())->toBe([$someoneElses->id]);
});
