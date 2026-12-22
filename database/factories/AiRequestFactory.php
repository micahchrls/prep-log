<?php

namespace Database\Factories;

use App\Enums\AiRequestKind;
use App\Enums\AiRequestStatus;
use App\Models\AiRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRequest>
 */
class AiRequestFactory extends Factory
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
            'kind' => AiRequestKind::FoodDraft,
            'model' => 'claude-opus-5-6',
            'input_tokens' => 1000,
            'output_tokens' => 200,
            'cost_microdollars' => 8000,
            'status' => AiRequestStatus::Completed,
        ];
    }
}
