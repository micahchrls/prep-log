<?php

namespace Database\Factories;

use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LiftSet>
 */
class LiftSetFactory extends Factory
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
            // A starter exercise, which the migration adds.
            'exercise_id' => fn () => Exercise::query()->firstWhere('name', 'Bench Press'),
            'date' => now(),
            'weight_kg' => 80,
            'reps' => 5,
            'rpe' => null,
        ];
    }
}
