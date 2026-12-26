<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LoggedPerson;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('signs in and opens Today', function () {
    $user = LoggedPerson::byWeek([80, 80.5], eaten: 2000);
    LoggedPerson::startGoal($user);

    visit('/login')
        ->type('email', $user->email)
        ->type('password', 'password')
        ->click('@login-button')
        ->assertPathIs('/dashboard')
        ->assertSee('Goal: cut')
        ->assertNoJavaScriptErrors();
});
