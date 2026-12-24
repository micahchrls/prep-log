<?php

use App\Enums\GoalType;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\User;
use Tests\Support\LoggedPerson;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/** @param  array<string, mixed>  $profile */
function personOnBody(array $profile = [], ?float $weightKg = 80): User
{
    $user = User::factory()->has(Profile::factory()->state(['height_cm' => 180, ...$profile]))->create();

    if ($weightKg !== null) {
        $user->weighIns()->create(['date' => '2026-03-10', 'weight_kg' => $weightKg]);
    }

    return $user;
}

/** @return array<string, mixed> */
function bodyProps(User $user, ?string $part = null): array
{
    return test()->actingAs($user)->get(route('body', array_filter(['part' => $part])))->assertOk()->inertiaProps();
}

it('opens on Overview, with every part at its own address', function (?string $part, string $shown) {
    expect(bodyProps(personOnBody(), $part)['part'])->toBe($shown);
})->with([
    'no part' => [null, 'overview'],
    'overview' => ['overview', 'overview'],
    'measurements' => ['measurements', 'measurements'],
    'unknown' => ['nonsense', 'overview'],
]);

it('shows the figures of the example man', function () {
    $overview = bodyProps(personOnBody())['overview'];

    expect($overview['bmi'])->toMatchArray(['value' => 24.7, 'category' => 'healthy', 'weightKg' => 80, 'isAverage' => true])
        ->and($overview['idealWeight'])->toEqual([
            'lowest' => 71.5, 'highest' => 77.3,
            'formulas' => [
                ['name' => 'Hamwi', 'kg' => 77.3], ['name' => 'Devine', 'kg' => 75.0],
                ['name' => 'Robinson', 'kg' => 72.6], ['name' => 'Miller', 'kg' => 71.5],
            ],
        ])
        ->and($overview['potential'])->toEqual([
            'fitsBest' => true,
            'weights' => [['bodyFat' => 5, 'kg' => 80.0], ['bodyFat' => 10, 'kg' => 84.4], ['bodyFat' => 15, 'kg' => 89.4]],
        ]);
});

it('shows the figures of the example woman, without a potential', function () {
    $overview = bodyProps(personOnBody(['formula' => 'female', 'height_cm' => 165], 62))['overview'];

    expect($overview['bmi'])->toMatchArray(['value' => 22.8, 'category' => 'healthy'])
        ->and(array_column($overview['idealWeight']['formulas'], 'kg'))->toEqual([56.4, 56.9, 57.4, 59.8])
        ->and($overview['potential'])->toBeNull()
        ->and($overview['formula'])->toBe('female');
});

it('ignores a part that isn\'t text', function () {
    $this->actingAs(personOnBody())->get('/body?part[]=overview')->assertOk();
});

it('never shows a BMI that contradicts its category', function (float $weightKg, float $shown, string $category) {
    expect(bodyProps(personOnBody(weightKg: $weightKg))['overview']['bmi'])
        ->toMatchArray(['value' => $shown, 'category' => $category]);
})->with([
    // 18.457, 24.969 and 29.969, which would round up into the next category.
    'just under 18.5' => [59.8, 18.4, 'underweight'],
    'just under 25' => [80.9, 24.9, 'healthy'],
    'just under 30' => [97.1, 29.9, 'overweight'],
]);

it('uses the 7-day average, or else the latest weigh-in', function (array $weighIns, float $weightKg, bool $isAverage) {
    $user = personOnBody(weightKg: null);
    foreach ($weighIns as $date => $kg) {
        $user->weighIns()->create(['date' => $date, 'weight_kg' => $kg]);
    }

    expect(bodyProps($user)['overview']['bmi'])->toMatchArray(['weightKg' => $weightKg, 'isAverage' => $isAverage]);
})->with([
    'average' => [['2026-03-04' => 80, '2026-03-10' => 82, '2026-03-03' => 100], 81, true],
    'latest' => [['2026-02-20' => 90, '2026-03-03' => 85], 85, false],
]);

it('shows the warnings the app already has for a low weight', function (float $weightKg, ?string $text) {
    // At 180 cm, a BMI of 18.5 is 59.94 kg and 20 is 64.8 kg.
    $user = personOnBody(weightKg: $weightKg);
    $warning = bodyProps($user)['overview']['bmi']['warning'];

    $text === null ? expect($warning)->toBeNull() : expect($warning)->toContain($text);

    $cut = collect($this->get(route('goal'))->inertiaProps('options'))->firstWhere('type', 'cut');
    expect($warning)->toBe($cut['refusal'] ?? $cut['warning']);
})->with([
    'below 18.5' => [59.9, 'a cut isn\'t safe for you'],
    '18.5' => [60, 'close to the underweight range'],
    'just below 20' => [64.7, 'close to the underweight range'],
    '20' => [64.8, null],
]);

it('says to stop a cut below 18.5, as Today does', function (GoalType $goal, bool $stopCut) {
    $user = personOnBody(weightKg: 59);
    Goal::factory()->for($user)->create(['type' => $goal]);

    expect(bodyProps($user)['overview']['bmi']['stopCut'])->toBe($stopCut);
})->with(['on a cut' => [GoalType::Cut, true], 'on maintenance' => [GoalType::Maintenance, false]]);

it('gives examples with the calories the Goal screen would give', function (Closure $person, string $maintenanceFrom) {
    $user = $person();
    $examples = bodyProps($user)['overview']['examples'];
    $goals = collect($this->get(route('goal'))->inertiaProps('options'))->keyBy('type');

    expect(array_column($examples, 'goal'))->toBe(['maintenance', 'cut', 'bulk'])
        ->and($goals['maintenance']['workings']['maintenanceFrom'])->toBe($maintenanceFrom);

    foreach ($examples as $example) {
        expect($example['calories'])->toBe($goals[$example['goal']]['calories'])
            ->and(array_column($example['splits'], 'name'))->toBe(['moderate', 'lower', 'higher']);

        foreach ($example['splits'] as $split) {
            expect(4 * $split['protein'] + 4 * $split['carbs'] + 9 * $split['fat'])->toBeGreaterThanOrEqual($example['calories']);
        }
    }
})->with([
    'by the formula' => [fn () => personOnBody(), 'formula'],
    'from own logs' => [fn () => LoggedPerson::byWeek([80, 80], eaten: 2500), 'logs'],
]);

it('keeps a cut\'s examples at the floor or the cut limit', function () {
    // A small, inactive, older woman, whose cut stops at the calorie floor.
    $user = personOnBody(['formula' => 'female', 'height_cm' => 155, 'activity_level' => 'sitting', 'date_of_birth' => '1956-01-01'], 55);

    $cut = collect(bodyProps($user)['overview']['examples'])->firstWhere('goal', 'cut');

    expect($cut['calories'])->toBeGreaterThanOrEqual(1200)->toBeLessThan(1210);
});

it('has no figures for a cut below a BMI of 18.5', function () {
    $overview = bodyProps(personOnBody(weightKg: 59))['overview'];

    expect(array_column($overview['examples'], 'goal'))->toBe(['maintenance', 'bulk']);
});

it('still shows what only needs a height without a weigh-in', function () {
    $overview = bodyProps(personOnBody(weightKg: null))['overview'];

    expect($overview['bmi'])->toBeNull()
        ->and($overview['examples'])->toBe([])
        ->and($overview['idealWeight']['highest'])->toBe(77.3);
});

it('changes no goal or target', function () {
    $user = personOnBody();

    bodyProps($user);

    $this->assertDatabaseEmpty('goals');
    $this->assertDatabaseEmpty('targets');
});

it('shows someone tracking only Measurements and none of the figures', function (?string $part) {
    $user = personOnBody(['tracking_only' => true]);
    $props = bodyProps($user, $part);

    expect($props['part'])->toBe('measurements')
        ->and($props['parts'])->not->toContain('overview')
        ->and($props)->not->toHaveKey('overview')
        ->and(json_encode($props))->not->toContain('bmi')->not->toContain('Hamwi')->not->toContain('potential');
})->with(['no part' => [null], 'measurements' => ['measurements']]);

it('refuses Overview to someone tracking only', function () {
    $this->actingAs(personOnBody(['tracking_only' => true]))->get(route('body', ['part' => 'overview']))->assertForbidden();
});
