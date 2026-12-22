<?php

use App\Models\Profile;
use App\Models\User;
use App\Models\WeighIn;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

dataset('screens needing set-up', ['dashboard', 'trends', 'lifts', 'body', 'coach']);

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function setupDetails(array $changes = []): array
{
    return [
        'date_of_birth' => '1990-05-20',
        'height_cm' => '178.5',
        'weight_kg' => '82.4',
        'formula' => 'male',
        'activity_level' => 'light',
        'timezone' => 'Europe/London',
        'health_condition' => '0',
        ...$changes,
    ];
}

it('saves the details and the weight as today\'s weigh-in', function () {
    $this->travelTo('2026-03-10 12:00:00');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('setup.store'), setupDetails())
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'date_of_birth' => '1990-05-20',
        'height_cm' => 178.5,
        'formula' => 'male',
        'activity_level' => 'light',
        'timezone' => 'Europe/London',
        'tracking_only' => false,
    ]);
    $this->assertDatabaseHas('weigh_ins', [
        'user_id' => $user->id,
        'date' => '2026-03-10',
        'weight_kg' => 82.4,
    ]);
});

it('prompts for set-up on each main screen until it is finished', function (string $screen) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route($screen))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('needsSetup', true));

    Profile::factory()->for($user)->create();

    $this->actingAs($user->fresh())
        ->get(route($screen))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->missing('needsSetup'));
})->with('screens needing set-up');

it('refuses anyone under 18 and saves nothing', function () {
    $this->travelTo('2026-03-10 12:00:00');

    $this->actingAs(User::factory()->create())
        ->post(route('setup.store'), setupDetails(['date_of_birth' => '2008-03-11']))
        ->assertSessionHasErrors([
            'date_of_birth' => 'Prep Log is for adults. You need to be 18 or over, because calorie advice for adults is not safe for people who are still growing.',
        ]);

    $this->assertDatabaseEmpty('profiles');
    $this->assertDatabaseEmpty('weigh_ins');
});

it('accepts someone on their 18th birthday in their own timezone', function (string $timezone, bool $accepted) {
    // 11 March in Auckland, still 10 March in Los Angeles.
    $this->travelTo('2026-03-10 23:30:00');

    $this->actingAs(User::factory()->create())
        ->post(route('setup.store'), setupDetails(['date_of_birth' => '2008-03-11', 'timezone' => $timezone]));

    $this->assertDatabaseCount('profiles', $accepted ? 1 : 0);
})->with([
    'already their birthday' => ['Pacific/Auckland', true],
    'still the day before' => ['America/Los_Angeles', false],
]);

it('dates the first weigh-in in the person\'s timezone near midnight UTC', function (string $now, string $timezone, string $today) {
    $this->travelTo($now);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('setup.store'), setupDetails(['timezone' => $timezone]));

    $this->assertDatabaseHas('weigh_ins', ['user_id' => $user->id, 'date' => $today]);
    expect($user->profile->today()->toDateString())->toBe($today);
})->with([
    'ahead of UTC' => ['2026-03-10 23:30:00', 'Pacific/Auckland', '2026-03-11'],
    'behind UTC' => ['2026-03-11 00:30:00', 'America/Los_Angeles', '2026-03-10'],
    'UTC itself' => ['2026-03-10 23:30:00', 'UTC', '2026-03-10'],
]);

it('stores only whether the health answer was yes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('setup.store'), setupDetails([
        'health_condition' => '1',
        'health_reason' => 'pregnant',
    ]));

    expect($user->profile->tracking_only)->toBeTrue();
    expect(DB::table('profiles')->get()->toJson())->not->toContain('pregnant');
});

it('refuses details that are missing or out of range', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->create())
        ->post(route('setup.store'), setupDetails([$field => $value]))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('profiles');
})->with([
    'no date of birth' => ['date_of_birth', ''],
    'impossible date of birth' => ['date_of_birth', '1990-02-31'],
    'date of birth before 1900' => ['date_of_birth', '1899-12-31'],
    'too short' => ['height_cm', '99.9'],
    'too tall' => ['height_cm', '250.1'],
    'too light' => ['weight_kg', '29.9'],
    'too heavy' => ['weight_kg', '300.1'],
    'unknown formula' => ['formula', 'other'],
    'unknown activity level' => ['activity_level', 'extreme'],
    'unknown timezone' => ['timezone', 'Mars/Olympus'],
    'no health answer' => ['health_condition', ''],
]);

it('keeps the first details when set-up is submitted again', function () {
    $user = User::factory()->has(Profile::factory()->state(['height_cm' => 170]))->create();

    $this->actingAs($user)
        ->post(route('setup.store'), setupDetails())
        ->assertRedirect(route('dashboard'));

    expect($user->profile->refresh()->height_cm)->toBe(170.0);
    $this->assertDatabaseEmpty('weigh_ins');
});

it('opens the set-up form only while it is needed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('setup.create'))->assertOk();

    Profile::factory()->for($user)->create();

    $this->actingAs($user->fresh())->get(route('setup.create'))->assertRedirect(route('dashboard'));
});

it('does not share body details with every page', function () {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->get(route('trends'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('auth.user.id', $user->id)
            ->missing('auth.user.profile'));
});

it('deletes the profile and weigh-ins with the account', function () {
    $user = User::factory()->has(Profile::factory())->has(WeighIn::factory())->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertDatabaseEmpty('profiles');
    $this->assertDatabaseEmpty('weigh_ins');
});
