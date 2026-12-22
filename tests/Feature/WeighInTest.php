<?php

use App\Models\Profile;
use App\Models\User;
use App\Models\WeighIn;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

it('adds a weigh-in for today or a past date', function (string $date) {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('weigh-ins.store'), ['date' => $date, 'weight_kg' => '81.35'])
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('weigh_ins', ['user_id' => $user->id, 'date' => $date, 'weight_kg' => 81.35]);
})->with(['today' => '2026-03-10', 'long ago' => '2019-01-01']);

it('replaces the weigh-in already on that date', function () {
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-09', 'weight_kg' => 80]);
    $someoneElses = WeighIn::factory()->create(['date' => '2026-03-09', 'weight_kg' => 70]);

    $this->actingAs($user)->post(route('weigh-ins.store'), ['date' => '2026-03-09', 'weight_kg' => '81']);

    expect($user->weighIns()->sole()->weight_kg)->toBe(81.0)
        ->and($someoneElses->refresh()->weight_kg)->toBe(70.0);
});

it('refuses a weigh-in that is out of range or in the future', function (array $changes, string $field) {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->post(route('weigh-ins.store'), ['date' => '2026-03-10', 'weight_kg' => '80', ...$changes])
        ->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('weigh_ins');
})->with([
    'under 30 kg' => [['weight_kg' => '29.99'], 'weight_kg'],
    'over 300 kg' => [['weight_kg' => '300.01'], 'weight_kg'],
    'no weight' => [['weight_kg' => ''], 'weight_kg'],
    'tomorrow' => [['date' => '2026-03-11'], 'date'],
    'not a date' => [['date' => '10/03/2026'], 'date'],
    'no date' => [['date' => ''], 'date'],
]);

it('accepts weights at both limits', function (string $weight) {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->post(route('weigh-ins.store'), ['date' => '2026-03-10', 'weight_kg' => $weight])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('weigh_ins', 1);
})->with(['30', '300']);

it('decides what is a future date in the person\'s timezone', function (string $timezone, bool $accepted) {
    // 11 March in Auckland, still 10 March in Los Angeles.
    $this->travelTo('2026-03-10 23:30:00');
    $user = User::factory()->has(Profile::factory()->state(['timezone' => $timezone]))->create();

    $this->actingAs($user)->post(route('weigh-ins.store'), ['date' => '2026-03-11', 'weight_kg' => '80']);

    $this->assertDatabaseCount('weigh_ins', $accepted ? 1 : 0);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', true],
    'behind UTC' => ['America/Los_Angeles', false],
]);

it('edits a weigh-in', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $weighIn = WeighIn::factory()->for($user)->create(['date' => '2026-03-09', 'weight_kg' => 80]);

    $this->actingAs($user)
        ->put(route('weigh-ins.update', $weighIn), ['date' => '2026-03-08', 'weight_kg' => '79.5'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('weigh_ins', ['id' => $weighIn->id, 'date' => '2026-03-08', 'weight_kg' => 79.5]);
});

it('replaces the weigh-in on the date another one is moved to', function () {
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-08', 'weight_kg' => 90]);
    $moved = WeighIn::factory()->for($user)->create(['date' => '2026-03-09', 'weight_kg' => 80]);
    $someoneElses = WeighIn::factory()->create(['date' => '2026-03-08']);

    $this->actingAs($user)
        ->put(route('weigh-ins.update', $moved), ['date' => '2026-03-08', 'weight_kg' => '80'])
        ->assertSessionHasNoErrors();

    expect($user->weighIns()->sole()->id)->toBe($moved->id);
    $this->assertModelExists($someoneElses);
});

it('deletes a weigh-in', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $weighIn = WeighIn::factory()->for($user)->create();

    $this->actingAs($user)->delete(route('weigh-ins.destroy', $weighIn))->assertRedirect();

    $this->assertModelMissing($weighIn);
});

it('returns not found for another person\'s weigh-in', function () {
    $weighIn = WeighIn::factory()->create(['date' => '2026-03-09', 'weight_kg' => 80]);

    $this->actingAs(User::factory()->has(Profile::factory())->create());

    $this->put(route('weigh-ins.update', $weighIn), ['date' => '2026-03-09', 'weight_kg' => '50'])->assertNotFound();
    $this->delete(route('weigh-ins.destroy', $weighIn))->assertNotFound();
    $this->delete('/weigh-ins/99999999999999999999')->assertNotFound();

    expect($weighIn->refresh()->weight_kg)->toBe(80.0);
});

it('sends someone who has not finished set-up to do that first', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('weigh-ins.store'), ['date' => '2026-03-10', 'weight_kg' => '80'])
        ->assertRedirect(route('setup.create'));

    $this->assertDatabaseEmpty('weigh_ins');
});

it('needs an account', function () {
    $this->post(route('weigh-ins.store'))->assertRedirect(route('login'));
});
