<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;

function registerWith(string $email): TestResponse
{
    return test()->post(route('register.store'), [
        'name' => 'Sam Example',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);
}

it('registers a listed email in any letter case', function (string $listed, string $typed) {
    config(['auth.registration_allowed_emails' => $listed]);

    registerWith($typed)->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    expect(User::sole()->email)->toBe('sam@example.com');
})->with([
    'same case' => ['sam@example.com', 'sam@example.com'],
    'typed in capitals' => ['sam@example.com', 'SAM@Example.com'],
    'listed in capitals' => ['Sam@Example.COM', 'sam@example.com'],
    'among others, with spaces' => ['alex@example.com, sam@example.com ,kim@example.com', 'sam@example.com'],
]);

it('refuses an unlisted email and creates no account', function (string $email) {
    config(['auth.registration_allowed_emails' => 'sam@example.com']);

    registerWith($email)->assertSessionHasErrors([
        'email' => 'Prep Log is invite-only, and this email address is not on the list.',
    ]);

    $this->assertGuest();
    $this->assertDatabaseEmpty('users');
})->with([
    'someone else' => 'stranger@example.com',
    'part of a listed email' => 'am@example.com',
]);

it('lets nobody register when the list is empty', function (?string $list) {
    config(['auth.registration_allowed_emails' => $list]);

    registerWith('sam@example.com')->assertSessionHasErrors('email');

    $this->assertDatabaseEmpty('users');
})->with([
    'not set' => null,
    'blank' => '',
    'only separators' => ' , ',
]);
