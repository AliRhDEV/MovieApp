<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Notifications\ReviewLikedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewLikeController extends Controller
{
    public function store(Request $request, Review $review): RedirectResponse
    {
        $this->authorizeVisibleOtherReview($request, $review);

        $like = $request->user()->reviewLikes()->firstOrCreate(['review_id' => $review->id]);

        // Notify the author only on a new like, so liking twice does not notify twice (S2-38).
        if ($like->wasRecentlyCreated) {
            $review->user->notify(new ReviewLikedNotification($request->user(), $review));
        }

        return $this->backToMovie($request, $review)
            ->with('status', __('Review marked as helpful.'));
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $this->authorizeVisibleOtherReview($request, $review);

        $request->user()->reviewLikes()->where('review_id', $review->id)->delete();

        return $this->backToMovie($request, $review)
            ->with('status', __('Helpful mark removed.'));
    }

    private function authorizeVisibleOtherReview(Request $request, Review $review): void
    {
        abort_if($review->is_hidden, 404);
        abort_if($review->user_id === $request->user()->id, 403);
    }

    private function backToMovie(Request $request, Review $review): RedirectResponse
    {
        $sort = $request->input('sort') === 'helpful' ? 'helpful' : 'newest';

        return redirect()->route('movies.show', [
            'id' => $review->movie->tmdb_id,
            'sort' => $sort,
        ]);
    }
}
