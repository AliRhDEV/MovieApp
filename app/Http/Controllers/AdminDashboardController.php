<?php

namespace App\Http\Controllers;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\MovieList;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        // The eight numbers on the cards, asked as one query instead of eight.
        $counts = [
            'users' => User::query(),
            'blocked_users' => User::where('is_blocked', true),
            'reviews' => Review::query(),
            'hidden_reviews' => Review::where('is_hidden', true),
            'lists' => MovieList::query(),
            'movies' => Movie::query(),
            'open_discussion_rooms' => DiscussionRoom::whereNull('closed_at'),
            'hidden_discussion_messages' => DiscussionMessage::where('is_hidden', true),
        ];

        $query = DB::query();
        foreach ($counts as $name => $count) {
            $query->selectSub($count->selectRaw('COUNT(*)'), $name);
        }

        $stats = array_map('intval', (array) $query->first());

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
