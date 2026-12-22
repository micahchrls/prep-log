<?php

namespace App\Http\Requests\Logs;

use App\Concerns\BodyValidationRules;
use App\Concerns\LogValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveWeighInRequest extends FormRequest
{
    use BodyValidationRules, LogValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'date' => $this->logDateRules($this->user()->profile),
            'weight_kg' => $this->weightRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->logDateMessages();
    }
}
