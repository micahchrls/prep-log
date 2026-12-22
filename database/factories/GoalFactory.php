<?php

namespace Database\Factories;

use App\Enums\GoalType;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => GoalType::Cut,
            'started_on' => now(),
            'ended_on' => null,
            'starting_weight_kg' => 80,
        ];
    }
}
