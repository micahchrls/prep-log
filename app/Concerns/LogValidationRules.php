<?php

namespace App\Concerns;

use App\Models\Profile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

trait LogValidationRules
{
    /**
     * Get the validation rules for the date of a log entry: today or earlier in the person's timezone.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function logDateRules(Profile $profile): array
    {
        return [
            'bail',
            'required',
            'date_format:Y-m-d',
            'after_or_equal:1900-01-01',
            'before_or_equal:'.$profile->today()->toDateString(),
        ];
    }

    /**
     * Get the validation rules for the date of a draft, which is empty when the text names no day.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function draftDateRules(Profile $profile): array
    {
        return ['nullable', ...array_filter($this->logDateRules($profile), fn (mixed $rule): bool => $rule !== 'required')];
    }

    /**
     * @return array<string, string>
     */
    protected function logDateMessages(): array
    {
        return [
            'date.before_or_equal' => __('Choose today or an earlier date.'),
            'date.after_or_equal' => __('Check the year of this date.'),
        ];
    }

    /**
     * The day whose entries to show: today unless the address names another usable one.
     */
    protected function chosenLogDate(Request $request, Profile $profile): string
    {
        $chosen = Validator::make($request->query(), ['date' => $this->logDateRules($profile)]);

        return $chosen->passes() ? $chosen->validated()['date'] : $profile->today()->toDateString();
    }
}
