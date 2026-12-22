<?php

namespace App\Concerns;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait LiftValidationRules
{
    /** The most equal sets that can be added at once. */
    protected const int MAX_EQUAL_SETS = 20;

    /**
     * Get the validation rules for a set, apart from its exercise and date.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function liftRules(bool $isBodyweight): array
    {
        return [
            // Only a bodyweight exercise can be done with nothing added.
            'weight_kg' => ['bail', 'required', 'numeric', 'decimal:0,2', $isBodyweight ? 'min:0' : 'gt:0', 'max:1000'],
            'reps' => ['required', 'integer', 'between:1,100'],
            'rpe' => ['nullable', 'numeric', 'between:1,10', 'multiple_of:0.5'],
        ];
    }

    /**
     * Get the validation rules for the number of equal sets to add.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function setCountRules(): array
    {
        return ['required', 'integer', 'between:1,'.self::MAX_EQUAL_SETS];
    }

    /**
     * Get the validation rules for an exercise the person can use.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function exerciseRules(User $user): array
    {
        return ['bail', 'required', 'integer', Rule::in(Exercise::query()->availableTo($user)->pluck('id'))];
    }

    /**
     * Get the validation rules for a new exercise's name, which must not be in the person's list yet.
     *
     * @return array<int, ValidationRule|array<mixed>|string|\Closure>
     */
    protected function exerciseNameRules(User $user): array
    {
        return [
            'bail',
            'required',
            'string',
            'max:80',
            function (string $attribute, string $value, \Closure $fail) use ($user): void {
                // Compared here because the databases disagree on letter case outside English.
                $taken = Exercise::query()->availableTo($user)->pluck('name')
                    ->contains(fn (string $name): bool => Str::lower($name) === Str::lower($value));

                if ($taken) {
                    $fail(__('This exercise is already in your list.'));
                }
            },
        ];
    }
}
