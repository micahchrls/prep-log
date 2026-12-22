<?php

namespace Database\Factories;

use App\Enums\CheckInResult;
use App\Models\CheckIn;
use App\Models\Goal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CheckIn>
 */
class CheckInFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'goal_id' => Goal::factory(),
            'date' => now(),
            'result' => CheckInResult::Keep,
            'figures' => [],
            'reasons' => ['Your weight is on track.'],
        ];
    }
}
