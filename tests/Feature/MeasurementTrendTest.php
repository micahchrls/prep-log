<?php

use App\Models\Measurement;
use App\Models\Profile;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('gives each measurement its latest value, change since the first and points', function () {
    $user = User::factory()->has(Profile::factory())->create();
    // Saved out of order on purpose.
    Measurement::factory()->for($user)->create(['date' => '2026-03-01', 'waist_cm' => 84.2, 'arm_cm' => null]);
    Measurement::factory()->for($user)->create(['date' => '2026-01-01', 'waist_cm' => 88.5, 'arm_cm' => null]);
    Measurement::factory()->for($user)->create(['date' => '2026-02-01', 'waist_cm' => 86, 'arm_cm' => 35.5]);
    Measurement::factory()->for($user)->create(['date' => '2026-03-05', 'waist_cm' => null, 'chest_cm' => 101, 'arm_cm' => 36]);
    Measurement::factory()->create(['date' => '2026-03-06', 'waist_cm' => 120]);

    $this->actingAs($user)->get(route('body'))->assertInertia(function (AssertableInertia $page) {
        $props = $page->toArray()['props'];
        $trends = collect($props['trends'])->keyBy('site');

        expect($trends['waist'])->toMatchArray(['latest' => 84.2, 'change' => -4.3])
            ->and($trends['waist']['points'])->toBe([
                ['date' => '2026-01-01', 'cm' => 88.5],
                ['date' => '2026-02-01', 'cm' => 86],
                ['date' => '2026-03-01', 'cm' => 84.2],
            ])
            ->and($trends['arm'])->toMatchArray(['latest' => 36, 'change' => 0.5])
            // One record has nothing to compare with.
            ->and($trends['chest'])->toMatchArray(['latest' => 101, 'change' => null])
            ->and($trends->has('thigh'))->toBeFalse()
            ->and(collect($props['measurements'])->pluck('date')->all())
            ->toBe(['2026-03-05', '2026-03-01', '2026-02-01', '2026-01-01']);
    });
});

it('gives the person\'s own today for new records', function (string $timezone, string $today) {
    $this->travelTo('2026-03-10 23:30:00');

    $this->actingAs(User::factory()->has(Profile::factory()->state(['timezone' => $timezone]))->create())
        ->get(route('body'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('today', $today));
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-11'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-10'],
]);
