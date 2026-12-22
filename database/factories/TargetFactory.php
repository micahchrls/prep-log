<?php

namespace Database\Factories;

use App\Enums\TargetSource;
use App\Models\Goal;
use App\Models\Target;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Target>
 */
class TargetFactory extends Factory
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
            'calories' => 2234,
            'protein' => 160,
            'carbs' => 259,
            'fat' => 62,
            'effective_on' => now(),
            'source' => TargetSource::Start,
        ];
    }
}
