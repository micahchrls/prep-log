<?php

namespace App\Concerns;

use App\Enums\ActivityLevel;
use App\Enums\Formula;
use App\Models\Profile;
use App\Models\WeighIn;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait BodyValidationRules
{
    /**
     * Get the validation rules for the details targets are calculated from.
     *
     * @param  mixed  $timezone  the submitted timezone, which decides whether someone is 18 today
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function bodyDetailRules(mixed $timezone): array
    {
        $known = is_string($timezone) && in_array($timezone, timezone_identifiers_list(\DateTimeZone::ALL_WITH_BC), true);
        $latestAdultBirthday = Profile::todayIn($known ? $timezone : 'UTC')->subYearsNoOverflow(18)->toDateString();

        return [
            'date_of_birth' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$latestAdultBirthday],
            'height_cm' => ['required', 'numeric', 'decimal:0,1', 'between:100,250'],
            'formula' => ['required', Rule::enum(Formula::class)],
            'activity_level' => ['required', Rule::enum(ActivityLevel::class)],
            'timezone' => ['required', 'string', 'timezone:all_with_bc'],
        ];
    }

    /**
     * Get the validation rules for a body weight in kg.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function weightRules(): array
    {
        return ['required', 'numeric', 'decimal:0,2', 'between:'.WeighIn::MIN_KG.','.WeighIn::MAX_KG];
    }

    /**
     * @return array<string, string>
     */
    protected function bodyDetailMessages(): array
    {
        return [
            'date_of_birth.before_or_equal' => __('Prep Log is for adults. You need to be 18 or over, because calorie advice for adults is not safe for people who are still growing.'),
            'date_of_birth.after_or_equal' => __('Check the year of your date of birth.'),
            'health_condition.required' => __('Answer yes or no.'),
        ];
    }
}
