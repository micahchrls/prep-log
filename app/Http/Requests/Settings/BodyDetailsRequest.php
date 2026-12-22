<?php

namespace App\Http\Requests\Settings;

use App\Concerns\BodyValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BodyDetailsRequest extends FormRequest
{
    use BodyValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return $this->bodyDetailRules($this->input('timezone'));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->bodyDetailMessages();
    }
}
