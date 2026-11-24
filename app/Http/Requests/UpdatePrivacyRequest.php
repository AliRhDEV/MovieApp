<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePrivacyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // An unchecked checkbox is omitted from the request.
        $this->merge([
            'is_profile_public' => $this->input('is_profile_public', '0'),
            'show_activity' => $this->input('show_activity', '0'),
        ]);
    }

    public function rules(): array
    {
        return [
            'is_profile_public' => ['required', 'boolean'],
            'show_activity' => ['required', 'boolean'],
        ];
    }
}
