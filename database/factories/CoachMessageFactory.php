<?php

namespace Database\Factories;

use App\Enums\CoachRole;
use App\Models\CoachMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoachMessage>
 */
class CoachMessageFactory extends Factory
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
            'role' => CoachRole::User,
            'text' => fake()->sentence(),
        ];
    }
}
