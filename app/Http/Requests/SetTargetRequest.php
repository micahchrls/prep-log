<?php

namespace App\Http\Requests;

use App\Guidance\Macros;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SetTargetRequest extends FormRequest
{
    /**
     * Someone tracking only gets no targets.
     */
    public function authorize(): bool
    {
        return ! $this->user()->profile->tracking_only;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $grams = ['required', 'integer', 'between:0,2000'];

        return ['protein' => $grams, 'carbs' => $grams, 'fat' => $grams];
    }

    public function macros(): Macros
    {
        return new Macros($this->integer('protein'), $this->integer('carbs'), $this->integer('fat'));
    }
}
