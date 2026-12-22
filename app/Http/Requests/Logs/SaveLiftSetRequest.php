<?php

namespace App\Http\Requests\Logs;

use App\Concerns\LiftValidationRules;
use App\Concerns\LogValidationRules;
use App\Models\Exercise;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveLiftSetRequest extends FormRequest
{
    use LiftValidationRules, LogValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $user = $this->user();
        $exerciseId = filter_var($this->input('exercise_id'), FILTER_VALIDATE_INT);
        $isBodyweight = $exerciseId !== false
            && Exercise::query()->availableTo($user)->whereKey($exerciseId)->value('is_bodyweight');

        return [
            'exercise_id' => $this->exerciseRules($user),
            'date' => $this->logDateRules($user->profile),
            ...$this->liftRules((bool) $isBodyweight),
            // Editing changes a single set.
            ...$this->isMethod('POST') ? ['count' => $this->setCountRules()] : [],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->logDateMessages(),
            'rpe.multiple_of' => __('Use half steps, such as 8 or 8.5.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'exercise_id' => __('exercise'),
            'weight_kg' => __('weight'),
            'rpe' => __('RPE'),
            'count' => __('number of sets'),
        ];
    }

    /**
     * What to store, apart from the number of sets.
     *
     * @return array<string, mixed>
     */
    public function liftSet(): array
    {
        return $this->safe()->except('count');
    }
}
