<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * «My year in movies» numbers for one member and one year (S3-21).
 * Seven queries, cached 10 minutes per member and year; forget() is called when the member
 * marks a movie watched or writes, edits or deletes a review (see AppServiceProvider).
 */
class YearStatsService
{
    /** Days, months and the year itself are counted in Beirut time (FR-7). */
    public const TIMEZONE = 'Asia/Beirut';

    public const CACHE_MINUTES = 10;

    public function forUser(User $user, int $year): array
    {
        $key = sprintf('year-stats:%d:%d:v%d', $user->id, $year, $this->version($user));

        return Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn () => $this->compute($user, $year));
    }

    /** Drop the member's cached years: the version number in every cache key changes. */
    public function forget(int $userId): void
    {
        Cache::forever($this->versionKey($userId), $this->versionFor($userId) + 1);
    }

    /** Longest run of consecutive days. Input: sorted, distinct 'Y-m-d' dates. */
    public static function longestStreak(array $days): array
    {
        $best = ['days' => 0, 'from' => null, 'to' => null];
        $runStart = null;
        $previous = null;

        foreach ($days as $day) {
            $date = CarbonImmutable::parse($day);
            $runStart = ($previous && $previous->addDay()->isSameDay($date)) ? $runStart : $date;
            $length = (int) $runStart->diffInDays($date) + 1;

            if ($length > $best['days']) {
                $best = ['days' => $length, 'from' => $runStart->toDateString(), 'to' => $date->toDateString()];
            }

            $previous = $date;
        }

        return $best;
    }

    /** Minutes to hours with one decimal, e.g. 2250 → 37.5. */
    public static function hours(int $minutes): float
    {
        return round($minutes / 60, 1);
    }

    private function compute(User $user, int $year): array
    {
        // The year starts and ends at midnight in Beirut; the database stores UTC.
        $from = CarbonImmutable::create($year, 1, 1, 0, 0, 0, self::TIMEZONE)->utc();
        $to = $from->setTimezone(self::TIMEZONE)->addYear()->utc();

        $watches = fn () => DB::table('watch_history')
            ->where('watch_history.user_id', $user->id)
            ->where('watch_history.watched_at', '>=', $from)
            ->where('watch_history.watched_at', '<', $to);

        // 1. Totals. Rewatches count in watches and hours; an unknown runtime counts as 0 (FR-2).
        $totals = $watches()
            ->join('movies', 'movies.id', '=', 'watch_history.movie_id')
            ->selectRaw('COUNT(*) AS watches, COUNT(DISTINCT watch_history.movie_id) AS movies,
                COALESCE(SUM(movies.runtime), 0) AS minutes,
                SUM(CASE WHEN movies.runtime IS NULL THEN 1 ELSE 0 END) AS unknown_runtime')
            ->first();

        // 2. Dates and titles of the watches. Months, streak, first and last movie are worked out in
        //    Beirut time, which SQL cannot do the same way on SQLite and Postgres (summer time).
        $timeline = $watches()
            ->join('movies', 'movies.id', '=', 'watch_history.movie_id')
            ->orderBy('watch_history.watched_at')
            ->orderBy('watch_history.id')
            ->get(['watch_history.watched_at', 'movies.title', 'movies.tmdb_id'])
            ->map(fn ($row) => [
                'at' => CarbonImmutable::parse($row->watched_at, 'UTC')->setTimezone(self::TIMEZONE),
                'title' => $row->title,
                'tmdb_id' => $row->tmdb_id,
            ]);

        $months = array_fill(1, 12, 0);
        foreach ($timeline as $watch) {
            $months[$watch['at']->month]++;
        }

        $days = $timeline->map(fn ($watch) => $watch['at']->toDateString())->unique()->values()->all();

        // 3. Top five genres by watches (FR-4).
        $genres = $watches()
            ->join('movie_genre', 'movie_genre.movie_id', '=', 'watch_history.movie_id')
            ->join('genres', 'genres.id', '=', 'movie_genre.genre_id')
            ->groupBy('genres.id', 'genres.name')
            ->selectRaw('genres.name, COUNT(*) AS total')
            ->orderByDesc('total')
            ->orderBy('genres.name')
            ->limit(5)
            ->pluck('total', 'name')
            ->map(fn ($total) => (int) $total)
            ->all();

        // 4. Ratings of the reviews written that year, hidden ones included: it is the member's own data (BR-2).
        $ratings = DB::table('reviews')
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->groupBy('rating')
            ->selectRaw('rating, COUNT(*) AS total')
            ->pluck('total', 'rating');

        $distribution = [];
        foreach (range(1, 5) as $stars) {
            $distribution[$stars] = (int) ($ratings[$stars] ?? 0);
        }
        $reviewCount = array_sum($distribution);
        $average = $reviewCount > 0
            ? round(array_sum(array_map(fn ($stars, $total) => $stars * $total, array_keys($distribution), $distribution)) / $reviewCount, 1)
            : null;

        // 5 and 6. Most-watched actor and director (FR-6); null when there is no credit data.
        $topPerson = fn (string $type) => $watches()
            ->join('movie_credits', 'movie_credits.movie_id', '=', 'watch_history.movie_id')
            ->join('people', 'people.id', '=', 'movie_credits.person_id')
            ->where('movie_credits.credit_type', $type)
            ->groupBy('people.id', 'people.name', 'people.tmdb_id')
            ->selectRaw('people.tmdb_id, people.name, COUNT(*) AS total')
            ->orderByDesc('total')
            ->orderBy('people.name')
            ->first();

        return [
            'year' => $year,
            'movies' => (int) ($totals->movies ?? 0),
            'watches' => (int) ($totals->watches ?? 0),
            'hours' => self::hours((int) ($totals->minutes ?? 0)),
            'unknownRuntime' => (int) ($totals->unknown_runtime ?? 0),
            'months' => $months,
            'genres' => $genres,
            'averageRating' => $average,
            'reviewCount' => $reviewCount,
            'ratingDistribution' => $distribution,
            'topActor' => $this->person($topPerson('actor')),
            'topDirector' => $this->person($topPerson('director')),
            'streak' => self::longestStreak($days),
            'first' => $timeline->first() ? ['title' => $timeline->first()['title'], 'tmdb_id' => $timeline->first()['tmdb_id'], 'date' => $timeline->first()['at']->toDateString()] : null,
            'last' => $timeline->last() ? ['title' => $timeline->last()['title'], 'tmdb_id' => $timeline->last()['tmdb_id'], 'date' => $timeline->last()['at']->toDateString()] : null,
            // 7. Years that have data, for the year switcher (FR-8).
            'years' => $this->yearsWithData($user, $year),
        ];
    }

    /** tmdb_id, not the local id: the people.show route expects a TMDB id (PersonController). */
    private function person(?object $row): ?array
    {
        return $row ? [
            'tmdb_id' => $row->tmdb_id !== null ? (int) $row->tmdb_id : null,
            'name' => $row->name,
            'watches' => (int) $row->total,
        ] : null;
    }

    /**
     * Years with data in Beirut time, like the rest of the page (FR-7).
     * The year changes on 1 January, when Beirut is always UTC+2 (no summer time),
     * so shifting the stored UTC time by that offset gives the right year on every database.
     *
     * @return array<int, int> newest first; the current year is always offered
     */
    private function yearsWithData(User $user, int $year): array
    {
        $hours = (int) (CarbonImmutable::create(2000, 1, 1, 0, 0, 0, self::TIMEZONE)->utcOffset() / 60);

        $expression = match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%Y', watched_at, '+{$hours} hours') AS INTEGER)",
            'pgsql' => "CAST(EXTRACT(YEAR FROM watched_at + INTERVAL '{$hours} hours') AS INTEGER)",
            default => "YEAR(DATE_ADD(watched_at, INTERVAL {$hours} HOUR))",
        };

        return DB::table('watch_history')
            ->where('user_id', $user->id)
            ->selectRaw("DISTINCT {$expression} AS year")
            ->pluck('year')
            ->map(fn ($value) => (int) $value)
            ->push((int) now(self::TIMEZONE)->year, $year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    private function version(User $user): int
    {
        return $this->versionFor($user->id);
    }

    private function versionFor(int $userId): int
    {
        return (int) Cache::get($this->versionKey($userId), 0);
    }

    private function versionKey(int $userId): string
    {
        return "year-stats-version:{$userId}";
    }
}
