<?php

namespace App\Policies;

use App\Models\ReviewComment;
use App\Models\User;
use App\Services\ReviewCommentService;

/** S4-01 FR-3, FR-6: who may edit, delete, hide and restore a comment. */
class ReviewCommentPolicy
{
    /** The author, within 15 minutes of posting. */
    public function update(User $user, ReviewComment $comment): bool
    {
        return $comment->user_id === $user->id
            && ! $comment->is_hidden
            && $comment->created_at->gt(now()->subMinutes(ReviewCommentService::EDIT_MINUTES));
    }

    /** The author or an admin. */
    public function delete(User $user, ReviewComment $comment): bool
    {
        return $comment->user_id === $user->id || $user->isAdmin();
    }

    public function moderate(User $user, ReviewComment $comment): bool
    {
        return $user->isAdmin();
    }
}
