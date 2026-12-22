<?php

use App\Models\FoodEntry;
use App\Models\Profile;
use App\Models\User;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function foodDetails(array $changes = []): array
{
    return [
        'date' => '2026-03-10',
        'name' => 'Porridge',
        'calories' => '350.5',
        'protein' => '12.5',
        'carbs' => '55',
        'fat' => '8',
        ...$changes,
    ];
}

it('adds a food entry for today or a past date', function (string $date) {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->from(route('dashboard', ['date' => $date]))
        ->post(route('food-entries.store'), foodDetails(['date' => $date]))
        ->assertRedirect(route('dashboard', ['date' => $date]));

    $this->assertDatabaseHas('food_entries', [
        'user_id' => $user->id,
        'date' => $date,
        'name' => 'Porridge',
        'calories' => 350.5,
        'protein' => 12.5,
        'carbs' => 55,
        'fat' => 8,
        'is_estimate' => false,
    ]);
})->with(['today' => '2026-03-10', 'long ago' => '2019-01-01']);

it('keeps several entries for the same date', function () {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user);
    $this->post(route('food-entries.store'), foodDetails());
    $this->post(route('food-entries.store'), foodDetails());

    expect($user->foodEntries()->count())->toBe(2);
});

it('marks and unmarks an entry as an estimate', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $this->actingAs($user);

    $this->post(route('food-entries.store'), foodDetails(['is_estimate' => '1']));
    $entry = $user->foodEntries()->sole();
    expect($entry->is_estimate)->toBeTrue();

    // An unticked checkbox isn't sent at all.
    $this->put(route('food-entries.update', $entry), foodDetails());
    expect($entry->refresh()->is_estimate)->toBeFalse();
});

it('accepts a whole day pasted as one entry', function () {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->post(route('food-entries.store'), foodDetails([
            'name' => 'Day total', 'calories' => '3850', 'protein' => '210', 'carbs' => '480', 'fat' => '120',
        ]))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('food_entries', ['name' => 'Day total', 'calories' => 3850]);
});

it('refuses an entry that is incomplete, impossible or in the future', function (string $field, string $value) {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->post(route('food-entries.store'), foodDetails([$field => $value]))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('food_entries');
})->with([
    'tomorrow' => ['date', '2026-03-11'],
    'no date' => ['date', ''],
    'no name' => ['name', ''],
    'no calories' => ['calories', ''],
    'negative calories' => ['calories', '-1'],
    'absurd calories' => ['calories', '1000000'],
    'no protein' => ['protein', ''],
    'negative carbs' => ['carbs', '-1'],
    'fat that is not a number' => ['fat', 'lots'],
]);

it('decides what is a future date in the person\'s timezone', function (string $timezone, bool $accepted) {
    $this->travelTo('2026-03-10 23:30:00');
    $user = User::factory()->has(Profile::factory()->state(['timezone' => $timezone]))->create();

    $this->actingAs($user)->post(route('food-entries.store'), foodDetails(['date' => '2026-03-11']));

    $this->assertDatabaseCount('food_entries', $accepted ? 1 : 0);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', true],
    'behind UTC' => ['America/Los_Angeles', false],
]);

it('edits a food entry', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $entry = FoodEntry::factory()->for($user)->create(['date' => '2026-03-10']);

    $this->actingAs($user)
        ->put(route('food-entries.update', $entry), foodDetails(['date' => '2026-03-08', 'name' => 'Rice', 'calories' => '200']))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('food_entries', [
        'id' => $entry->id, 'date' => '2026-03-08', 'name' => 'Rice', 'calories' => 200,
    ]);
});

it('deletes a food entry', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $entry = FoodEntry::factory()->for($user)->create();

    $this->actingAs($user)->delete(route('food-entries.destroy', $entry))->assertRedirect();

    $this->assertModelMissing($entry);
});

it('returns not found for another person\'s food entry', function () {
    $entry = FoodEntry::factory()->create(['name' => 'Soup']);

    $this->actingAs(User::factory()->has(Profile::factory())->create());

    $this->put(route('food-entries.update', $entry), foodDetails())->assertNotFound();
    $this->delete(route('food-entries.destroy', $entry))->assertNotFound();
    $this->delete('/food-entries/99999999999999999999')->assertNotFound();

    expect($entry->refresh()->name)->toBe('Soup');
});

it('deletes food entries with the account', function () {
    $user = User::factory()->has(Profile::factory())->create();
    FoodEntry::factory()->for($user)->create();
    $someoneElses = FoodEntry::factory()->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect(FoodEntry::query()->pluck('id')->all())->toBe([$someoneElses->id]);
});
