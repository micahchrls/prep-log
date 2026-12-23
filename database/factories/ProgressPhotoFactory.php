<?php

namespace Database\Factories;

use App\Enums\PhotoPose;
use App\Models\ProgressPhoto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A record without a file. AddPhoto makes both.
 *
 * @extends Factory<ProgressPhoto>
 */
class ProgressPhotoFactory extends Factory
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
            'pose' => PhotoPose::FrontRelaxed,
            'path' => 'progress-photos/none.jpg',
            'width' => 900,
            'height' => 1200,
        ];
    }
}
