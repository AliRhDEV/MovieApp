<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Services\MovieApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/** Guest landing page at / (S4-17). Members go straight to the app. */
class LandingController extends Controller
{
    /** How many trending posters and community reviews the page shows (FR-3, FR-5). */
    public const TRENDING_COUNT = 10;

    public const REVIEW_COUNT = 3;

    public const EXCERPT_LENGTH = 140;

    public function __invoke(Request $request, MovieApiService $movies): View|RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'movies.index');
        }

        return view('landing', [
            'trending' => $this->trending($movies),
            'reviews' => $this->communityReviews(),
        ]);
    }

    /** Ten posters from TMDB's weekly trending list; an empty list hides the strip (FR-3). */
    private function trending(MovieApiService $movies): array
    {
        try {
            $results = $movies->trendingMovies()['results'] ?? [];
        } catch (Throwable $e) {
            Log::warning('Landing page: TMDB trending is unavailable.', ['exception' => $e->getMessage()]);

            return [];
        }

        return collect($results)
            ->filter(fn ($movie) => is_array($movie) && ! empty($movie['id']) && ! empty($movie['poster_path']))
            ->take(self::TRENDING_COUNT)
            ->map(fn (array $movie) => [
                'tmdb_id' => (int) $movie['id'],
                'title' => (string) ($movie['title'] ?? ''),
                'poster_path' => (string) $movie['poster_path'],
            ])
            ->values()
            ->all();
    }

    /**
     * The three newest good reviews that anyone may read: not hidden, no spoilers, rating 4 or 5,
     * by a member whose profile is public, shows activity and is not blocked (FR-5, BR-1).
     * One query for the reviews, one for their authors and one for their movies (NFR-2).
     */
    private function communityReviews(): array
    {
        return Review::query()
            ->where('is_hidden', false)
            ->where('has_spoilers', false)
            ->where('rating', '>=', 4)
            ->whereHas('user', fn ($users) => $users
                ->where('is_profile_public', true)
                ->where('show_activity', true)
                ->where('is_blocked', false))
            ->with(['user:id,name', 'movie:id,tmdb_id,title,poster_path'])
            ->latest()
            ->latest('id')
            ->limit(self::REVIEW_COUNT)
            ->get()
            ->map(fn (Review $review) => [
                'rating' => (int) $review->rating,
                'excerpt' => Str::limit(trim((string) $review->body), self::EXCERPT_LENGTH),
                'author' => Str::before(trim($review->user->name), ' '),
                'movie_title' => $review->movie->title,
                'poster_path' => $review->movie->poster_path,
            ])
            ->all();
    }
}
