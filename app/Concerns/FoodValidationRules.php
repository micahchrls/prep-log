<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

trait FoodValidationRules
{
    /**
     * Get the validation rules for a food entry, apart from its date. The limits leave room for a whole day in one entry.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function foodRules(): array
    {
        $grams = ['required', 'numeric', 'decimal:0,1', 'between:0,2000'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'calories' => ['required', 'numeric', 'decimal:0,1', 'between:0,20000'],
            'protein' => $grams,
            'carbs' => $grams,
            'fat' => $grams,
            'is_estimate' => ['boolean'],
        ];
    }

    /**
     * Get the validation rules for the lines of a draft, which are those of single entries.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function foodLineRules(): array
    {
        $rules = ['lines' => ['required', 'list', 'max:50']];

        foreach (Arr::except($this->foodRules(), 'is_estimate') as $field => $fieldRules) {
            $rules["lines.*.{$field}"] = $fieldRules;
        }

        return $rules;
    }
}
