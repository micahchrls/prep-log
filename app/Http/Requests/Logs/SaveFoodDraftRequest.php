<?php

namespace App\Http\Requests\Logs;

use App\Concerns\FoodValidationRules;
use App\Concerns\LogValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveFoodDraftRequest extends FormRequest
{
    use FoodValidationRules, LogValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'date' => $this->logDateRules($this->user()->profile),
            ...$this->foodLineRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->logDateMessages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lines.*.name' => 'name',
            'lines.*.calories' => 'calories',
            'lines.*.protein' => 'protein',
            'lines.*.carbs' => 'carbs',
            'lines.*.fat' => 'fat',
        ];
    }
}
