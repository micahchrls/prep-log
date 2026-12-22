<?php

namespace App\Concerns;

use App\Models\Exercise;
use App\Models\ExerciseList;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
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
                if (ExerciseList::for($user)->find($value) !== null) {
                    $fail(__('This exercise is already in your list.'));
                }
            },
        ];
    }

    /**
     * Get the validation rules for the lines of a workout draft. Each is a number of equal sets of a named exercise.
     *
     * @return array<string, mixed>
     */
    protected function workoutLineRules(ExerciseList $exercises, mixed $lines): array
    {
        // Several lines can name the same new exercise. The first one says whether it is done with body weight.
        $areBodyweight = [];
        $isBodyweight = [];

        foreach (is_array($lines) ? $lines : [] as $index => $line) {
            $name = is_array($line) && is_string($line['exercise'] ?? null) ? $exercises->key($line['exercise']) : '';
            $areBodyweight[$name] ??= $exercises->find($name)->is_bodyweight ?? filter_var($line['is_bodyweight'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $isBodyweight[$index] = $areBodyweight[$name];
        }

        return [
            'lines' => ['required', 'list', 'max:50'],
            'lines.*.exercise' => ['bail', 'required', 'string', 'max:80'],
            'lines.*.is_bodyweight' => ['required', 'boolean'],
            'lines.*.weight_kg' => Rule::forEach(
                fn (mixed $value, string $attribute): array => $this->liftRules($isBodyweight[explode('.', $attribute)[1]] ?? false)['weight_kg'],
            ),
            'lines.*.reps' => $this->liftRules(false)['reps'],
            'lines.*.rpe' => $this->liftRules(false)['rpe'],
            'lines.*.count' => $this->setCountRules(),
        ];
    }
}
