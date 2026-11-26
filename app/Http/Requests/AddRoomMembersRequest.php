<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validates "add members" to a private room (S3-11). The follow rule is applied by DiscussionService. */
class AddRoomMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1', 'max:20'],
            'user_ids.*' => ['integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_ids.required' => __('Choose at least one member to add.'),
            'user_ids.max' => __('You can add at most 20 members at a time.'),
        ];
    }
}
