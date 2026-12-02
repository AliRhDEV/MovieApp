<?php

namespace App\Http\Controllers;

use App\Models\ReviewComment;
use App\Services\ReviewCommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** S4-01 FR-6: admins hide and restore comments, like reviews (S2-28). Inside the admin route group. */
class AdminCommentController extends Controller
{
    public function __construct(private ReviewCommentService $comments) {}

    public function hide(Request $request, ReviewComment $comment): RedirectResponse
    {
        Gate::authorize('moderate', $comment);
        $this->comments->setHidden($comment, $request->user(), true);

        return back()->with('status', __('The comment has been hidden.'));
    }

    public function restore(Request $request, ReviewComment $comment): RedirectResponse
    {
        Gate::authorize('moderate', $comment);
        $this->comments->setHidden($comment, $request->user(), false);

        return back()->with('status', __('The comment is visible again.'));
    }
}
