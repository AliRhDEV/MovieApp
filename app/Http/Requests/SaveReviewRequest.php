<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** A review sent through the API (S4-06): the same rules as the review form on the movie page. */
class SaveReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Who may change a review is decided by ReviewPolicy in the controller.
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:5000'],
            'has_spoilers' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array{rating: int, body: ?string, has_spoilers: bool} */
    public function reviewAttributes(): array
    {
        return [
            'rating' => (int) $this->validated('rating'),
            'body' => $this->validated('body'),
            'has_spoilers' => (bool) $this->validated('has_spoilers', false),
        ];
    }
}
