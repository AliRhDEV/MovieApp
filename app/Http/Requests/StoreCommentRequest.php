<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** S4-01 FR-1, BR-1: a comment of 1–500 characters, optionally a reply to a top-level comment of the same review. */
class StoreCommentRequest extends FormRequest
{
    /** Own error bag: the review form on the same page also has a "body" field. */
    protected $errorBag = 'comment';

    public function authorize(): bool
    {
        // Any signed-in member who is not blocked (auth + EnsureUserIsNotBlocked); hidden reviews give 404 in the controller.
        return true;
    }

    public function rules(): array
    {
        /** @var Review $review */
        $review = $this->route('review');

        return [
            'body' => ['required', 'string', 'max:500'],
            'parent_id' => [
                'nullable',
                'integer',
                // BR-1: only a top-level comment of this review can be answered, so replies stay one level deep.
                Rule::exists('review_comments', 'id')
                    ->where('review_id', $review->id)
                    ->whereNull('parent_id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'parent_id.exists' => __('You can only reply to a comment, not to a reply.'),
        ];
    }
}
