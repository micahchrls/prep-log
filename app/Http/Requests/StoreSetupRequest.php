<?php

namespace App\Http\Requests;

use App\Concerns\BodyValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSetupRequest extends FormRequest
{
    use BodyValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            ...$this->bodyDetailRules($this->input('timezone')),
            'weight_kg' => $this->weightRules(),
            'health_condition' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->bodyDetailMessages();
    }

    /**
     * The details to save on the profile. Of the health question, only its result is kept.
     *
     * @return array<string, mixed>
     */
    public function profileDetails(): array
    {
        return [
            ...$this->safe()->except(['weight_kg', 'health_condition']),
            'tracking_only' => $this->boolean('health_condition'),
        ];
    }
}
