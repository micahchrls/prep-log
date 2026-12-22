<?php

namespace App\Http\Requests\Logs;

use App\Concerns\LiftValidationRules;
use App\Concerns\LogValidationRules;
use App\Models\ExerciseList;
use Illuminate\Foundation\Http\FormRequest;

class SaveWorkoutDraftRequest extends FormRequest
{
    use LiftValidationRules, LogValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'date' => $this->logDateRules($user->profile),
            ...$this->workoutLineRules(ExerciseList::for($user), $this->input('lines')),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->logDateMessages(),
            'lines.*.rpe.multiple_of' => __('Use half steps, such as 8 or 8.5.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lines.*.exercise' => __('exercise'),
            'lines.*.weight_kg' => __('weight'),
            'lines.*.reps' => __('reps'),
            'lines.*.rpe' => __('RPE'),
            'lines.*.count' => __('number of sets'),
        ];
    }
}
