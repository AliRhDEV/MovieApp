<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validates "create a discussion room" on the movie page (S3-11). */
class StoreDiscussionRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }
}
