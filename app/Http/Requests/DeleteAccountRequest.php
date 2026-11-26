<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return $this->user()->password === null
            ? ['confirm_text' => ['required', Rule::in(['DELETE'])]]
            : ['current_password' => ['required', 'string', 'current_password:web']];
    }

    public function messages(): array
    {
        return ['confirm_text.in' => __('Type DELETE to confirm account deletion.')];
    }
}
