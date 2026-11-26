<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validates "create a movie night" (S3-02 FR-2). The host comes from the session, never the form. */
class StoreMovieNightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'starts_at' => ['required', 'date', 'after:now'],
            'location' => ['nullable', 'string', 'max:255', 'required_without:meeting_url'],
            'meeting_url' => ['nullable', 'url:http,https', 'max:255', 'required_without:location'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'starts_at.after' => __('Choose a date and time in the future.'),
            'location.required_without' => __('Add a place or a meeting link.'),
            'meeting_url.required_without' => __('Add a place or a meeting link.'),
            'meeting_url.url' => __('The meeting link must start with http:// or https://.'),
        ];
    }
}
