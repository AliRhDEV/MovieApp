<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // An unchecked checkbox is omitted from the request.
        $this->merge(['weekly_digest' => $this->input('weekly_digest', '0')]);
    }

    public function rules(): array
    {
        return [
            'weekly_digest' => ['required', 'boolean'],
        ];
    }
}
