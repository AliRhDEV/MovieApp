<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Services\ReviewCommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** S4-01: comments under a review (FR-1 to FR-4). */
class ReviewCommentController extends Controller
{
    public function __construct(private ReviewCommentService $comments) {}

    /** All comments of a visible review, 20 top-level comments per page. */
    public function index(Review $review): View
    {
        abort_if($review->is_hidden, 404);

        $review->load(['user:id,name', 'movie:id,tmdb_id,title']);

        return view('reviews.comments', [
            'review' => $review,
            'comments' => $this->comments->page($review),
            'total' => $review->comments()->count(),
        ]);
    }

    public function store(StoreCommentRequest $request, Review $review): RedirectResponse
    {
        // FR-2: a hidden review cannot get comments.
        abort_if($review->is_hidden, 404);

        $parentId = $request->validated('parent_id');
        $this->comments->post($review, $request->user(), $request->validated('body'), $parentId === null ? null : (int) $parentId);

        return back()->with('status', __('Comment posted.'));
    }

    /** FR-3: the author, within 15 minutes; sets edited_at. */
    public function update(Request $request, ReviewComment $comment): RedirectResponse
    {
        Gate::authorize('update', $comment);

        $validated = $request->validateWithBag('comment', ['body' => ['required', 'string', 'max:500']]);
        $this->comments->edit($comment, $validated['body']);

        return back()->with('status', __('Comment updated.'));
    }

    /** FR-3: the author or an admin; the replies are deleted with it. */
    public function destroy(ReviewComment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $this->comments->delete($comment);

        return back()->with('status', __('Comment deleted.'));
    }
}
