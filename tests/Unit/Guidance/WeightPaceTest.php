<?php

use App\Enums\GoalType;
use App\Guidance\WeightPace;

it('compares the weekly rate with what the goal aims for', function (float $rate, ?GoalType $goal, string $sentence) {
    expect(WeightPace::describe($rate, $goal, 80.0))->toBe($sentence);
})->with([
    'cut' => [-0.224, GoalType::Cut, 'Falling 0.22% a week. A cut aims to lose 0.5% to 1%.'],
    'bulk' => [0.3, GoalType::Bulk, 'Rising 0.3% a week. A bulk aims to gain 0.25% to 0.5%.'],
    'strength' => [0.1, GoalType::Strength, 'Rising 0.1% a week. A strength goal aims to gain up to 0.25%.'],
    'recomp' => [-0.1, GoalType::Recomp, 'Falling 0.1% a week. A recomp aims to stay within 2% of 80 kg.'],
    'maintenance' => [0.1, GoalType::Maintenance, 'Rising 0.1% a week. Maintenance aims to stay within 2% of 80 kg.'],
    'steady' => [0.0, GoalType::Cut, 'Your average is steady. A cut aims to lose 0.5% to 1%.'],
    'steady once rounded' => [-0.004, null, 'Your average is steady.'],
    'no goal' => [-0.5, null, 'Falling 0.5% a week.'],
]);

it('says nothing without a weekly rate', function () {
    expect(WeightPace::describe(null, GoalType::Cut, 80.0))->toBeNull();
});
