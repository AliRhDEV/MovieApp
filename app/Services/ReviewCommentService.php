<?php

namespace App\Services;

use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\User;
use App\Notifications\CommentRepliedNotification;
use App\Notifications\ReviewCommentedNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** S4-01: posting, editing, deleting and moderating comments on reviews, and loading them for pages. */
class ReviewCommentService
{
    /** Top-level comments shown under each review on the movie page (FR-4). */
    public const PREVIEW = 3;

    /** Comments per page on the "all comments" page (FR-4). */
    public const PER_PAGE = 20;

    /** How long the author can still edit a comment (FR-3). */
    public const EDIT_MINUTES = 15;

    public function post(Review $review, User $author, string $body, ?int $parentId = null): ReviewComment
    {
        $comment = DB::transaction(function () use ($review, $author, $body, $parentId) {
            $comment = new ReviewComment(['body' => $body, 'parent_id' => $parentId]);
            $comment->review()->associate($review);
            $comment->user()->associate($author);
            $comment->save();

            return $comment;
        });

        $this->notify($review, $comment, $author);

        return $comment;
    }

    public function edit(ReviewComment $comment, string $body): void
    {
        $comment->forceFill(['body' => $body, 'edited_at' => now()])->save();
    }

    /** Its replies go with it (foreign key cascade). */
    public function delete(ReviewComment $comment): void
    {
        $comment->delete();
    }

    /** Hide or restore (FR-6). Only writes when the state really changes. */
    public function setHidden(ReviewComment $comment, User $admin, bool $hidden): void
    {
        if ($comment->is_hidden === $hidden) {
            return;
        }

        // Moderation columns are not mass assignable on purpose.
        $comment->forceFill([
            'is_hidden' => $hidden,
            'hidden_by' => $hidden ? $admin->id : null,
            'hidden_at' => $hidden ? now() : null,
        ])->save();
    }

    /**
     * Gives each review of a movie page its newest top-level comments with their replies, as the
     * "previewComments" relation, in 2 queries for the whole page (NFR-3). No window function, so it
     * works the same on PostgreSQL and SQLite: query 1 reads only ids, PHP keeps 3 per review,
     * query 2 loads those comments and their replies with the author's name.
     *
     * @param  Collection<int, Review>  $reviews
     */
    public function attachPreview(Collection $reviews): void
    {
        if ($reviews->isEmpty()) {
            return;
        }

        $previewIds = ReviewComment::query()
            ->whereIn('review_id', $reviews->modelKeys())
            ->whereNull('parent_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'review_id'])
            ->groupBy('review_id')
            ->flatMap(fn (Collection $comments) => $comments->take(self::PREVIEW)->pluck('id'));

        $loaded = $previewIds->isEmpty() ? collect() : $this->withAuthor(ReviewComment::query())
            ->where(fn (Builder $query) => $query
                ->whereIn('review_comments.id', $previewIds)
                ->orWhereIn('review_comments.parent_id', $previewIds))
            ->get();

        $threads = $this->threads($loaded);

        foreach ($reviews as $review) {
            $review->setRelation('previewComments', $threads->get($review->id, collect())->values());
        }
    }

    /** All top-level comments of a review, newest first, with their replies (FR-4). */
    public function page(Review $review): LengthAwarePaginator
    {
        $page = $this->withAuthor($review->comments()->getQuery())
            ->whereNull('review_comments.parent_id')
            ->orderByDesc('review_comments.created_at')
            ->orderByDesc('review_comments.id')
            ->paginate(self::PER_PAGE);

        $replies = $page->isEmpty() ? collect() : $this->withAuthor(ReviewComment::query())
            ->whereIn('review_comments.parent_id', $page->getCollection()->modelKeys())
            ->get();

        $byParent = $replies->sortBy(fn (ReviewComment $reply) => [$reply->created_at->getTimestamp(), $reply->id])->groupBy('parent_id');
        $page->getCollection()->each(fn (ReviewComment $comment) => $comment->setRelation('replies', $byParent->get($comment->id, collect())->values()));

        return $page;
    }

    /** Joins the author's name so the list needs no extra query for users. */
    private function withAuthor(Builder $query): Builder
    {
        return $query
            ->join('users', 'users.id', '=', 'review_comments.user_id')
            ->select('review_comments.*', 'users.name as author_name');
    }

    /**
     * Top-level comments newest first, each with its replies oldest first, grouped by review.
     *
     * @param  Collection<int, ReviewComment>  $loaded
     * @return Collection<int, Collection<int, ReviewComment>>
     */
    private function threads(Collection $loaded): Collection
    {
        $replies = $loaded->whereNotNull('parent_id')
            ->sortBy(fn (ReviewComment $reply) => [$reply->created_at->getTimestamp(), $reply->id])
            ->groupBy('parent_id');

        return $loaded->whereNull('parent_id')
            ->sortByDesc(fn (ReviewComment $comment) => [$comment->created_at->getTimestamp(), $comment->id])
            ->each(fn (ReviewComment $comment) => $comment->setRelation('replies', $replies->get($comment->id, collect())->values()))
            ->groupBy('review_id');
    }

    /**
     * FR-5: the review author is told about a comment, the parent author about a reply; nobody is
     * told about their own action, and nobody gets two notifications for one comment.
     */
    private function notify(Review $review, ReviewComment $comment, User $author): void
    {
        $parentAuthor = $comment->parent_id ? $comment->parent()->with('user')->first()?->user : null;

        if ($parentAuthor && $parentAuthor->id !== $author->id) {
            $parentAuthor->notify(new CommentRepliedNotification($author, $review, $comment));
        }

        $reviewAuthor = $review->user;
        if ($reviewAuthor && $reviewAuthor->id !== $author->id && $reviewAuthor->id !== $parentAuthor?->id) {
            $reviewAuthor->notify(new ReviewCommentedNotification($author, $review, $comment));
        }
    }
}
