<?php

namespace App\Http\Requests;

use App\Enums\GoalType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartGoalRequest extends FormRequest
{
    /**
     * Someone tracking only gets no goal or targets.
     */
    public function authorize(): bool
    {
        return ! $this->user()->profile->tracking_only;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(GoalType::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['type.required' => __('Choose a goal.')];
    }
}
