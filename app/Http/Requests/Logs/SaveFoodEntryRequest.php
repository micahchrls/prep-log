<?php

namespace App\Http\Requests\Logs;

use App\Concerns\FoodValidationRules;
use App\Concerns\LogValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveFoodEntryRequest extends FormRequest
{
    use FoodValidationRules, LogValidationRules;

    /**
     * An unticked checkbox isn't sent, so a missing value means "not an estimate".
     */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['is_estimate' => false]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'date' => $this->logDateRules($this->user()->profile),
            ...$this->foodRules(),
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
