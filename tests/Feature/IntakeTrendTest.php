<?php

use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * Someone on a target of 2,000 kcal and 150 g protein since 1 February.
 *
 * @param  array<string, mixed>  $profile
 */
function personEating(array $profile = []): User
{
    $user = User::factory()->has(Profile::factory()->state($profile))->create();
    $goal = Goal::factory()->for($user)->create(['started_on' => '2026-02-01']);
    Target::factory()->for($goal)->create([
        'effective_on' => '2026-02-01', 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60,
    ]);

    return $user;
}

function eat(User $user, string $date, float $calories, float $protein): void
{
    FoodEntry::factory()->for($user)->create(['date' => $date, 'calories' => $calories, 'protein' => $protein]);
}

it('charts each day against the target it had', function () {
    $user = personEating();
    eat($user, '2026-03-08', 900, 60);
    eat($user, '2026-03-08', 1000.5, 70);
    eat($user, '2026-03-10', 1500, 100);
    eat($user, '2026-02-11', 2000, 150); // the first day of 4 weeks
    eat($user, '2026-02-10', 2000, 150);
    FoodEntry::factory()->create(['date' => '2026-03-08', 'calories' => 5000]);
    $this->actingAs($user);
    $this->post(route('targets.store'), ['protein' => 160, 'carbs' => 200, 'fat' => 60]);

    $this->get(route('trends'))->assertInertia(function (AssertableInertia $page) {
        $days = collect($page->toArray()['props']['intake']['days'])->keyBy('date');

        expect($days['2026-03-08'])->toMatchArray([
            'calories' => 1900.5, 'protein' => 130, 'targetCalories' => 2000, 'targetProtein' => 150,
        ])
            ->and($days['2026-03-10'])->toMatchArray([
                'calories' => 1500, 'targetCalories' => 1980, 'targetProtein' => 160,
            ])
            ->and($days->keys()->all())->toBe(['2026-02-11', '2026-03-08', '2026-03-10']);
    });
});

it('sums up each week ending yesterday', function () {
    $user = personEating();

    // 3 to 9 March: five days on target, one with too little protein, one without food.
    foreach (range(3, 7) as $day) {
        eat($user, "2026-03-0{$day}", 2000, 150);
    }
    eat($user, '2026-03-08', 2000, 90);
    // Today never counts.
    eat($user, '2026-03-10', 9000, 500);

    foreach (['2026-02-24', '2026-02-27', '2026-03-02'] as $date) {
        WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => 80]);
    }
    foreach (['2026-03-03', '2026-03-06', '2026-03-09'] as $date) {
        WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => 79.6]);
    }

    $this->actingAs($user)->get(route('trends'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('weeks', 2) // the other two have nothing logged
        ->where('weeks.0.from', '2026-03-03')
        ->where('weeks.0.to', '2026-03-09')
        ->where('weeks.0.averageWeight', 79.6)
        ->where('weeks.0.weeklyChange', -0.5)
        ->where('weeks.0.averageCalories', 2000)
        ->where('weeks.0.averageProtein', 140)
        ->where('weeks.0.daysOnTarget', 5)
        ->where('weeks.0.daysWithTarget', 7)
        ->where('weeks.1.averageWeight', 80)
        ->where('weeks.1.weeklyChange', null)
        ->where('weeks.1.averageCalories', null)
        ->where('weeks.1.daysOnTarget', 0));
});

it('compares the oldest week shown with the one before it', function () {
    $user = personEating();
    // The four weeks shown start on 10 February.
    foreach (['2026-02-10' => 79.2, '2026-02-03' => 80] as $firstDay => $kg) {
        foreach ([0, 3, 6] as $days) {
            WeighIn::factory()->for($user)->create([
                'date' => CarbonImmutable::parse($firstDay)->addDays($days), 'weight_kg' => $kg,
            ]);
        }
    }

    $this->actingAs($user)->get(route('trends', ['range' => '4w']))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('weeks', 1)
        ->where('weeks.0.from', '2026-02-10')
        ->where('weeks.0.weeklyChange', -1));
});

it('goes back to the first log for all time', function () {
    $user = personEating();
    eat($user, '2026-01-20', 1800, 100);

    $this->actingAs($user)->get(route('trends', ['range' => 'all']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('intake.days.0.date', '2026-01-20')
        ->where('intake.days.0.targetCalories', null)
        ->where('weeks.0.from', '2026-01-20')
        ->where('weeks.0.averageCalories', 1800)
        ->where('weeks.0.daysOnTarget', null));
});

it('shows no targets to someone tracking only', function () {
    $user = personEating(['tracking_only' => true]);
    eat($user, '2026-03-08', 1900, 130);

    $this->actingAs($user)->get(route('trends'))->assertInertia(function (AssertableInertia $page) {
        $props = $page->toArray()['props'];

        expect(collect($props['intake']['days'])->pluck('targetCalories')->filter())->toBeEmpty()
            ->and(collect($props['weeks'])->pluck('daysOnTarget')->filter(fn ($days) => $days !== null))->toBeEmpty()
            ->and($props['weeks'][0]['averageCalories'])->toBe(1900);
    });
});

it('ends weeks on the person\'s own yesterday', function (string $timezone, string $lastDay) {
    $this->travelTo('2026-03-10 23:30:00');

    $user = personEating(['timezone' => $timezone]);
    eat($user, '2026-03-09', 2000, 150);

    $this->actingAs($user)
        ->get(route('trends'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('weeks.0.to', $lastDay));
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-10'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-09'],
]);

it('opens with 4 weeks when the range is a list', function () {
    $this->actingAs(personEating())
        ->get(route('trends', ['range' => ['12w']]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('range', '4w'));
});
