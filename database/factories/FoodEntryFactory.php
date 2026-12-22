<?php

namespace Database\Factories;

use App\Models\FoodEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FoodEntry>
 */
class FoodEntryFactory extends Factory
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
            'date' => now(),
            'name' => 'Chicken and rice',
            'calories' => 600,
            'protein' => 45,
            'carbs' => 70,
            'fat' => 15,
            'is_estimate' => false,
        ];
    }
}
