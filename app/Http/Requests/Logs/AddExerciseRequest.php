<?php

namespace App\Http\Requests\Logs;

use App\Concerns\LiftValidationRules;
use App\Enums\MuscleGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AddExerciseRequest extends FormRequest
{
    use LiftValidationRules;

    /**
     * Spaces never make a name different, and an unticked checkbox isn't sent.
     */
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        $this->merge(['name' => is_string($name) ? Str::squish($name) : $name]);
        $this->mergeIfMissing(['is_bodyweight' => false]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => $this->exerciseNameRules($this->user()),
            'is_bodyweight' => ['boolean'],
            // For the muscle map, which someone tracking only doesn't have.
            'main_group' => [Rule::prohibitedIf($this->user()->profile->tracking_only), 'nullable', Rule::enum(MuscleGroup::class)],
        ];
    }
}
