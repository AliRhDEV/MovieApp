<?php

namespace App\Services;

use App\Models\MovieNight;
use App\Models\Review;
use App\Models\User;
use App\Support\ParticipantResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/** Gathers the four sections of one member's weekly digest (S3-39 FR-3). */
class DigestBuilder
{
    private const MAX_RELEASES = 5;

    private const MAX_REVIEWS = 5;

    private const RELEASE_DAYS = 30;

    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(private MovieApiService $movieApi) {}

    /**
     * @return array{releases: array, reviews: Collection, nights: Collection, unread: int}
     */
    public function build(User $user): array
    {
        return [
            'releases' => $this->releases($user),
            'reviews' => $this->reviews($user),
            'nights' => $this->nights($user),
            'unread' => $user->unreadNotifications()->count(),
        ];
    }

    public function isEmpty(array $sections): bool
    {
        return $sections['releases'] === []
            && $sections['reviews']->isEmpty()
            && $sections['nights']->isEmpty()
            && $sections['unread'] === 0;
    }

    /** Upcoming releases (next 30 days) in the member's favourite genres, most popular first. */
    private function releases(User $user): array
    {
        $locale = $user->preferredLocale() ?? config('app.locale');
        $from = now()->addDay()->toDateString();
        $to = now()->addDays(self::RELEASE_DAYS)->toDateString();

        return $user->favoriteGenres()->pluck('tmdb_id')
            ->flatMap(fn ($genreId) => $this->upcomingForGenre((int) $genreId, $locale))
            ->filter(fn (array $movie) => ! empty($movie['id'])
                && ($movie['release_date'] ?? '') >= $from
                && ($movie['release_date'] ?? '') <= $to)
            ->unique('id')
            ->sortByDesc(fn (array $movie) => (float) ($movie['popularity'] ?? 0))
            ->take(self::MAX_RELEASES)
            ->values()
            ->all();
    }

    /** Asked once per genre and language, then shared by every member for an hour (NFR-1). */
    private function upcomingForGenre(int $genreId, string $locale): array
    {
        try {
            return Cache::remember(
                "digest:upcoming:{$genreId}:{$locale}",
                self::CACHE_TTL_SECONDS,
                fn () => $this->movieApi->inLocale($locale)
                    ->upcomingMoviesInGenre($genreId, self::RELEASE_DAYS)['results'] ?? []
            );
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            // TMDB is down: send the rest of the digest. Failures are not cached.
            report($e);

            return [];
        }
    }

    /** Best reviews of the last 7 days by followed members whose activity is visible (BR-2, S2-23). */
    private function reviews(User $user): Collection
    {
        $authorIds = $user->following()
            ->where('users.is_blocked', false)
            ->where('users.is_profile_public', true)
            ->where('users.show_activity', true)
            ->pluck('users.id');

        return Review::query()
            ->whereIn('user_id', $authorIds)
            ->where('is_hidden', false)
            ->where('created_at', '>=', now()->subDays(7))
            ->with(['user', 'movie'])
            ->withCount('likes')
            ->orderByDesc('likes_count')
            ->latest()
            ->limit(self::MAX_REVIEWS)
            ->get();
    }

    /** Nights in the next 7 days that the member hosts or has not declined. */
    private function nights(User $user): Collection
    {
        return MovieNight::query()
            ->visibleTo($user)
            ->upcoming()
            ->where('starts_at', '<=', now()->addDays(7))
            ->whereDoesntHave('participants', fn ($query) => $query
                ->where('user_id', $user->id)
                ->where('response', ParticipantResponse::DECLINED))
            ->orderBy('starts_at')
            ->get();
    }
}
