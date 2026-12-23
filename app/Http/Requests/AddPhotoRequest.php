<?php

namespace App\Http\Requests;

use App\Concerns\LogValidationRules;
use App\Enums\PhotoPose;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddPhotoRequest extends FormRequest
{
    use LogValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'date' => $this->logDateRules($this->user()->profile),
            'pose' => ['required', Rule::enum(PhotoPose::class)],
            // Checked by what is in the file, not by its name.
            'photo' => ['bail', 'required', 'file', 'max:2048', 'mimetypes:image/jpeg,image/png,image/webp'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->logDateMessages(),
            'pose' => __('Choose a pose.'),
            'photo' => __('Choose a JPEG, PNG or WebP photo.'),
            'photo.max' => __('Choose a photo of at most 2 MB.'),
        ];
    }
}
