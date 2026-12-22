<?php

use App\Models\User;

dataset('main screens', ['dashboard', 'trends', 'lifts', 'body', 'coach']);

it('opens each main screen for a signed-in person', function (string $screen) {
    $this->actingAs(User::factory()->create())
        ->get(route($screen))
        ->assertOk();
})->with('main screens');

it('sends guests from each main screen to sign in', function (string $screen) {
    $this->get(route($screen))->assertRedirect(route('login'));
})->with('main screens');

it('keeps the dashboard address', function () {
    expect(route('dashboard', absolute: false))->toBe('/dashboard');
});
