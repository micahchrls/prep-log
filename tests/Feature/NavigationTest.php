<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;

dataset('main screens', ['dashboard', 'trends', 'lifts', 'body', 'coach']);

it('opens each main screen for a signed-in person', function (string $screen) {
    $this->actingAs(User::factory()->create())
        ->get(route($screen))
        ->assertOk();
})->with('main screens');

it('sends guests from each main screen to sign in', function (string $screen) {
    $this->get(route($screen))->assertRedirect(route('login'));
})->with('main screens');

it('shows Today at the dashboard address', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertInertia(fn (AssertableInertia $page) => $page->component('today'));

    expect(route('dashboard', absolute: false))->toBe('/dashboard');
});
