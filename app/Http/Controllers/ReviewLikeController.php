<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewLikeController extends Controller
{
    public function store(Request $request, Review $review): RedirectResponse
    {
        $this->authorizeVisibleOtherReview($request, $review);

        $request->user()->reviewLikes()->firstOrCreate(['review_id' => $review->id]);

        return $this->backToMovie($request, $review)
            ->with('status', 'Review marked as helpful.');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $this->authorizeVisibleOtherReview($request, $review);

        $request->user()->reviewLikes()->where('review_id', $review->id)->delete();

        return $this->backToMovie($request, $review)
            ->with('status', 'Helpful mark removed.');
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
