<?php

namespace App\Http\Controllers;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\MovieList;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users' => User::count(),
            'blocked_users' => User::where('is_blocked', true)->count(),
            'reviews' => Review::count(),
            'hidden_reviews' => Review::where('is_hidden', true)->count(),
            'lists' => MovieList::count(),
            'movies' => Movie::count(),
            'open_discussion_rooms' => DiscussionRoom::whereNull('closed_at')->count(),
            'hidden_discussion_messages' => DiscussionMessage::where('is_hidden', true)->count(),
        ];

        $visibleReviews = static function (Builder $query): void {
            $query->where('is_hidden', false);
        };

        $rankedMovies = Movie::query()
            ->whereHas('reviews', $visibleReviews)
            ->withCount([
                'reviews as visible_reviews_count' => $visibleReviews,
            ])
            ->withAvg([
                'reviews as visible_reviews_avg_rating' => $visibleReviews,
            ], 'rating');

        $topRatedMovies = (clone $rankedMovies)
            ->orderByDesc('visible_reviews_avg_rating')
            ->orderByDesc('visible_reviews_count')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $mostReviewedMovies = (clone $rankedMovies)
            ->orderByDesc('visible_reviews_count')
            ->orderByDesc('visible_reviews_avg_rating')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'topRatedMovies' => $topRatedMovies,
            'mostReviewedMovies' => $mostReviewedMovies,
        ]);
    }
}
