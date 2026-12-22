<?php

use App\Models\Measurement;
use App\Models\Profile;
use App\Models\User;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * @param  array<string, string>  $changes
 * @return array<string, string>
 */
function measurementDetails(array $changes = []): array
{
    return ['date' => '2026-03-10', 'waist_cm' => '84.5', 'chest_cm' => '', 'arm_cm' => '', 'thigh_cm' => '', ...$changes];
}

function personMeasuring(string $timezone = 'UTC'): User
{
    return User::factory()->has(Profile::factory()->state(['timezone' => $timezone]))->create();
}

it('saves any of the four measurements for today or a past date', function (string $field, string $date) {
    $user = personMeasuring();

    $this->actingAs($user)
        ->from(route('body'))
        ->post(route('measurements.store'), measurementDetails(['waist_cm' => '', $field => '55.5', 'date' => $date]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('body'));

    $this->assertDatabaseHas('measurements', ['user_id' => $user->id, 'date' => $date, $field => 55.5]);
})->with(['waist_cm', 'chest_cm', 'arm_cm', 'thigh_cm'])->with(['2026-03-10', '2019-01-01']);

it('needs at least one measurement', function () {
    $this->actingAs(personMeasuring())
        ->post(route('measurements.store'), measurementDetails(['waist_cm' => '']))
        ->assertSessionHasErrors(['waist_cm' => 'Enter at least one measurement.']);

    $this->assertDatabaseEmpty('measurements');
});

it('replaces the record already on a date', function () {
    $user = personMeasuring();
    Measurement::factory()->for($user)->create(['date' => '2026-03-10', 'waist_cm' => 90, 'arm_cm' => 35]);

    $this->actingAs($user)->post(route('measurements.store'), measurementDetails())->assertSessionHasNoErrors();

    $record = $user->measurements()->sole();
    expect($record->waist_cm)->toBe(84.5)
        ->and($record->arm_cm)->toBeNull();
});

it('refuses values that are impossible or in the future', function (string $field, string $value) {
    $this->actingAs(personMeasuring())
        ->post(route('measurements.store'), measurementDetails([$field => $value]))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('measurements');
})->with([
    'tomorrow' => ['date', '2026-03-11'],
    'no date' => ['date', ''],
    'negative' => ['waist_cm', '-1'],
    'absurdly large' => ['chest_cm', '1000'],
    'not a number' => ['thigh_cm', 'wide'],
]);

it('decides what is a future date in the person\'s timezone', function (string $timezone, bool $accepted) {
    $this->travelTo('2026-03-10 23:30:00');

    $this->actingAs(personMeasuring($timezone))
        ->post(route('measurements.store'), measurementDetails(['date' => '2026-03-11']));

    $this->assertDatabaseCount('measurements', $accepted ? 1 : 0);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', true],
    'behind UTC' => ['America/Los_Angeles', false],
]);

it('edits a record, replacing another one on its new date', function () {
    $user = personMeasuring();
    $record = Measurement::factory()->for($user)->create(['date' => '2026-03-10']);
    $replaced = Measurement::factory()->for($user)->create(['date' => '2026-03-08']);
    $someoneElses = Measurement::factory()->create(['date' => '2026-03-08']);

    $this->actingAs($user)
        ->put(route('measurements.update', $record), measurementDetails(['date' => '2026-03-08', 'waist_cm' => '80']))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('measurements', ['id' => $record->id, 'date' => '2026-03-08', 'waist_cm' => 80]);
    $this->assertModelMissing($replaced);
    $this->assertModelExists($someoneElses);
});

it('deletes a record', function () {
    $user = personMeasuring();
    $record = Measurement::factory()->for($user)->create();

    $this->actingAs($user)->delete(route('measurements.destroy', $record))->assertRedirect();

    $this->assertModelMissing($record);
});

it('returns not found for another person\'s record', function () {
    $record = Measurement::factory()->create(['waist_cm' => 99]);
    $this->actingAs(personMeasuring());

    $this->put(route('measurements.update', $record), measurementDetails())->assertNotFound();
    $this->delete(route('measurements.destroy', $record))->assertNotFound();
    $this->delete('/measurements/99999999999999999999')->assertNotFound();

    expect($record->refresh()->waist_cm)->toBe(99.0);
});

it('deletes measurements with the account', function () {
    $user = personMeasuring();
    Measurement::factory()->for($user)->create();
    $someoneElses = Measurement::factory()->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect(Measurement::query()->pluck('id')->all())->toBe([$someoneElses->id]);
});
