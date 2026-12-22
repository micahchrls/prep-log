<?php

namespace App\Http\Requests\Logs;

use App\Concerns\LogValidationRules;
use App\Enums\MeasurementSite;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveMeasurementRequest extends FormRequest
{
    use LogValidationRules;

    /**
     * A field that isn't sent counts as empty, so that saving always replaces the whole record.
     */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(array_fill_keys($this->fields(), null));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $centimetres = ['nullable', 'numeric', 'decimal:0,1', 'between:10,300'];
        [$first, $others] = [$this->fields()[0], array_slice($this->fields(), 1)];

        return [
            'date' => $this->logDateRules($this->user()->profile),
            ...array_fill_keys($this->fields(), $centimetres),
            // Asked of the first field alone, so that leaving all of them empty gives one message.
            $first => ['required_without_all:'.implode(',', $others), ...$centimetres],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->logDateMessages(),
            'required_without_all' => __('Enter at least one measurement.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_combine(
            $this->fields(),
            array_map(fn (MeasurementSite $site): string => $site->value, MeasurementSite::cases()),
        );
    }

    /**
     * @return list<string>
     */
    private function fields(): array
    {
        return array_map(fn (MeasurementSite $site): string => $site->field(), MeasurementSite::cases());
    }
}
