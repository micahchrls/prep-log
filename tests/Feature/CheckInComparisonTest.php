<?php

use App\Enums\CheckInResult;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LoggedPerson;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

it('keeps the target from its own time as the one a check-in compares with', function (bool $isLatest) {
    // On a cut at a steady weight, so the check-in suggests less than the 2,000 kcal eaten.
    $user = LoggedPerson::byWeek([80, 80, 80], eaten: 2000);
    LoggedPerson::startGoal($user);
    $this->actingAs($user)->post(route('check-ins.store'));
    $checkIn = $user->activeGoal->latestCheckIn;
    expect($checkIn->result)->toBe(CheckInResult::Lower);

    $this->put(route('check-ins.decide', $checkIn), ['decision' => 'accepted']);
    $this->post(route('targets.store'), ['protein' => 160, 'carbs' => 230, 'fat' => 70]);

    if (! $isLatest) {
        $this->travel(14)->days();
        $user->activeGoal->checkIns()->create(['date' => now(), 'result' => CheckInResult::Keep, 'figures' => $checkIn->figures, 'reasons' => []]);
    }

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where(($isLatest ? 'latest' : 'history.0').'.id', $checkIn->id)
        ->where(($isLatest ? 'latest' : 'history.0').'.before', 2000)
        ->where(($isLatest ? 'latest' : 'history.0').'.suggestion.calories', $checkIn->calories)
        ->where(($isLatest ? 'latest' : 'history.0').'.decision', 'accepted'));
})->with(['the latest check-in' => true, 'an earlier one' => false]);
