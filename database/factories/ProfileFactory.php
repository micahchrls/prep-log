<?php

namespace Database\Factories;

use App\Enums\ActivityLevel;
use App\Enums\Formula;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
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
            'date_of_birth' => '1990-05-20',
            'height_cm' => 178,
            'formula' => Formula::Male,
            'activity_level' => ActivityLevel::Light,
            'timezone' => 'UTC',
            'tracking_only' => false,
        ];
    }

    /**
     * Indicate that the person can log but gets no targets or suggestions.
     */
    public function trackingOnly(): static
    {
        return $this->state(['tracking_only' => true]);
    }
}
