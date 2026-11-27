<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * «Who to follow» (S3-24): up to 10 members to follow, each with a reason.
 * Score = 3 × people I follow who follow them + 2 × shared favourite genres (max 3) + 1 if active reviewer.
 * Four queries at most; cached 15 minutes per member and cleared when they follow or unfollow.
 */
class FollowSuggestionService
{
    public const MAX = 10;

    public const CACHE_MINUTES = 15;

    /** «Active reviewer»: at least this many visible reviews in the last 30 days. */
    public const ACTIVE_REVIEWS = 3;

    /** @return Collection<int, array{id:int,name:string,avatar_path:?string,is_profile_public:bool,followers_count:int,reason:string,score:int}> */
    public function top(User $member, int $limit = self::MAX): Collection
    {
        // Reasons are written in the member's language, so each language is cached separately (S3-31).
        $key = sprintf('follow-suggestions:%d:v%d:%s', $member->id, (int) Cache::get($this->versionKey($member->id), 0), app()->getLocale());

        return collect(Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn () => $this->compute($member)))
            ->take($limit);
    }

    /** Called after the member follows or unfollows someone (BR-2). */
    public function forget(int $memberId): void
    {
        Cache::forever($this->versionKey($memberId), (int) Cache::get($this->versionKey($memberId), 0) + 1);
    }

    /** FR-2. */
    public static function score(int $mutuals, int $sharedGenres, bool $active): int
    {
        return 3 * $mutuals + 2 * min($sharedGenres, 3) + ($active ? 1 : 0);
    }

    /** FR-3: the strongest component, in this order: friends of friends, shared genre, active reviewer. */
    public static function reason(int $mutuals, ?string $mutualName, int $sharedGenres, ?string $genreName, bool $active): string
    {
        if ($mutuals > 0) {
            $others = $mutuals - 1;

            return $others > 0
                ? self::translate('Followed by :name and :count other|Followed by :name and :count others', ['name' => $mutualName], $others)
                : self::translate('Followed by :name', ['name' => $mutualName]);
        }

        if ($sharedGenres > 0) {
            // Genre names are stored in English; each one is a key in lang/*.json.
            return self::translate('Also likes :genre', ['genre' => self::translate((string) $genreName)]);
        }

        return self::translate($active ? 'Active reviewer' : 'Popular member');
    }

    /**
     * __() / trans_choice() in the member's language (S3-31). The plain unit test runs without the
     * framework, so it falls back to the English sentence with the same placeholders.
     */
    private static function translate(string $key, array $replace = [], ?int $number = null): string
    {
        if (app()->bound('translator')) {
            return $number === null ? __($key, $replace) : trans_choice($key, $number, $replace);
        }

        if ($number !== null) {
            $forms = explode('|', $key);
            $key = $number === 1 ? $forms[0] : ($forms[1] ?? $forms[0]);
            $replace['count'] = $number;
        }

        foreach ($replace as $name => $value) {
            $key = str_replace(':'.$name, (string) $value, $key);
        }

        return $key;
    }

    private function compute(User $me): array
    {
        // People I already follow, as a subquery so it costs no extra query.
        $followed = DB::table('user_follows')->where('follower_id', $me->id)->select('following_id');

        // 1. Friends of friends: who the people I follow follow, with one of those people's names.
        $mutuals = DB::table('user_follows as mine')
            ->join('user_follows as theirs', 'theirs.follower_id', '=', 'mine.following_id')
            ->join('users as via', 'via.id', '=', 'mine.following_id')
            ->where('mine.follower_id', $me->id)
            ->where('theirs.following_id', '<>', $me->id)
            ->whereNotIn('theirs.following_id', $followed)
            ->groupBy('theirs.following_id')
            ->selectRaw('theirs.following_id AS user_id, COUNT(*) AS total, MIN(via.name) AS via_name')
            ->orderByDesc('total')
            ->limit(50)
            ->get()
            ->keyBy('user_id');

        // 2. Shared favourite genres (S3-16), with the first shared genre's name.
        $genres = DB::table('user_genre_preferences as mine')
            ->join('user_genre_preferences as theirs', 'theirs.genre_id', '=', 'mine.genre_id')
            ->join('genres', 'genres.id', '=', 'mine.genre_id')
            ->where('mine.user_id', $me->id)
            ->where('theirs.user_id', '<>', $me->id)
            ->whereNotIn('theirs.user_id', $followed)
            ->groupBy('theirs.user_id')
            ->selectRaw('theirs.user_id AS user_id, COUNT(*) AS total, MIN(genres.name) AS genre_name')
            ->orderByDesc('total')
            ->limit(50)
            ->get()
            ->keyBy('user_id');

        // 3. Active reviewers: visible reviews in the last 30 days.
        $active = DB::table('reviews')
            ->where('is_hidden', false)
            ->where('created_at', '>=', now()->subDays(30))
            ->where('user_id', '<>', $me->id)
            ->whereNotIn('user_id', $followed)
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= ?', [self::ACTIVE_REVIEWS])
            ->limit(50)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $candidateIds = collect($mutuals->keys())->merge($genres->keys())->merge($active->keys())
            ->map(fn ($id) => (int) $id)->unique()->values();

        // 4. The candidates themselves, or popular members when nobody scored (FR-6).
        $fallback = $candidateIds->isEmpty();

        $users = User::query()
            ->when(! $fallback, fn (Builder $query) => $query->whereIn('users.id', $candidateIds))
            ->where('users.id', '<>', $me->id)
            ->whereNotIn('users.id', $followed)
            ->where('users.is_blocked', false)
            // Only visible reviews count, like the «Active reviewer» bonus above (review of PR 68).
            ->withCount(['followers', 'reviews' => fn (Builder $reviews) => $reviews->where('is_hidden', false)])
            ->withExists(['role as is_admin' => fn (Builder $role) => $role->where('name', 'admin')])
            ->when($fallback, fn (Builder $query) => $query->orderByDesc('followers_count')->orderBy('users.id')->limit(self::MAX * 3))
            ->get(['users.id', 'users.name', 'users.avatar_path', 'users.is_profile_public', 'users.role_id'])
            // FR-1: admins are suggested only when they also have visible reviews.
            ->reject(fn (User $user) => $user->is_admin && $user->reviews_count === 0);

        return $users
            ->map(function (User $user) use ($mutuals, $genres, $active, $fallback) {
                $mutual = $mutuals->get($user->id);
                $genre = $genres->get($user->id);
                $isActive = $active->has($user->id);
                $mutualCount = (int) ($mutual->total ?? 0);
                $genreCount = (int) ($genre->total ?? 0);

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar_path' => $user->avatar_path,
                    'is_profile_public' => (bool) $user->is_profile_public,
                    'followers_count' => (int) $user->followers_count,
                    'score' => $fallback ? 0 : self::score($mutualCount, $genreCount, $isActive),
                    'reason' => self::reason($mutualCount, $mutual->via_name ?? null, $genreCount, $genre->genre_name ?? null, $isActive),
                ];
            })
            // Score, then follower count, then id (FR-2).
            ->sortBy([['score', 'desc'], ['followers_count', 'desc'], ['id', 'asc']])
            ->take(self::MAX)
            ->values()
            ->all();
    }

    private function versionKey(int $memberId): string
    {
        return "follow-suggestions-version:{$memberId}";
    }
}
