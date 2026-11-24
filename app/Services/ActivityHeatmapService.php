<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Activity heatmap on profiles (S3-25): how many things a member did on each of the last 365 days.
 * A day's count is watches (owner and admins only) + visible reviews + public lists created that day.
 */
class ActivityHeatmapService
{
    /** Days are counted in Beirut time (FR-1). */
    public const TIMEZONE = 'Asia/Beirut';

    public const DAYS = 365;

    public const CACHE_MINUTES = 30;

    /** Lowest count of each colour level 1–4 (FR-3: 0, 1, 2–3, 4–6, 7+). */
    private const LEVELS = [1, 2, 4, 7];

    /**
     * @return array{days: array<string, int>, total: int, from: string, to: string}
     */
    public function forProfile(User $owner, bool $includePrivate): array
    {
        $today = CarbonImmutable::now(self::TIMEZONE)->toDateString();
        $viewer = $includePrivate ? 'private' : 'public';
        $key = "activity-heatmap:{$owner->id}:{$viewer}:{$this->version($owner->id)}:{$today}";

        return Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn () => $this->compute($owner, $includePrivate, $today));
    }

    /** A new watch, review or list makes the member's cached heatmaps out of date. */
    public function forget(int $userId): void
    {
        Cache::forever($this->versionKey($userId), $this->version($userId) + 1);
    }

    /** Colour level 0–4 of a day's count (FR-3). */
    public static function level(int $count): int
    {
        $level = 0;
        foreach (self::LEVELS as $index => $minimum) {
            if ($count >= $minimum) {
                $level = $index + 1;
            }
        }

        return $level;
    }

    /**
     * The grid: one column per week (Monday first), one row per weekday.
     * Days outside the range are null so the first and last weeks can be partial.
     *
     * @param  array<string, int>  $days  date => count, oldest first
     * @return list<list<array{date: string, count: int}|null>>
     */
    public static function weeks(array $days): array
    {
        if ($days === []) {
            return [];
        }

        $dates = array_keys($days);
        $first = CarbonImmutable::parse($dates[0]);
        $start = $first->subDays($first->dayOfWeekIso - 1);
        $weeks = [];

        for ($day = $start, $index = 0; $day->toDateString() <= end($dates); $day = $day->addDay(), $index++) {
            $date = $day->toDateString();
            $weeks[intdiv($index, 7)][$index % 7] = array_key_exists($date, $days)
                ? ['date' => $date, 'count' => $days[$date]]
                : null;
        }

        return array_map(fn (array $week) => array_replace(array_fill(0, 7, null), $week), $weeks);
    }

    private function compute(User $owner, bool $includePrivate, string $today): array
    {
        // Dates are walked in UTC so summer-time changes (at midnight in Beirut) cannot skip a day.
        $to = CarbonImmutable::parse($today, 'UTC');
        $from = $to->subDays(self::DAYS - 1);

        $days = [];
        for ($day = $from; $day <= $to; $day = $day->addDay()) {
            $days[$day->toDateString()] = 0;
        }

        // Start of the first day and end of today in Beirut time; the database stores UTC.
        $fromUtc = CarbonImmutable::parse($from->toDateString(), self::TIMEZONE)->utc();
        $toUtc = CarbonImmutable::parse($to->addDay()->toDateString(), self::TIMEZONE)->utc();

        $queries = [
            DB::table('reviews')->where('user_id', $owner->id)->where('is_hidden', false),
            DB::table('movie_lists')->where('user_id', $owner->id)->where('is_public', true),
        ];
        $columns = ['created_at', 'created_at'];

        if ($includePrivate) {
            $queries[] = DB::table('watch_history')->where('user_id', $owner->id);
            $columns[] = 'watched_at';
        }

        // One grouped query per table (NFR-1). Rows are grouped by UTC hour, then moved to the
        // Beirut day in PHP: a fixed SQL offset would be wrong for half the year (summer time).
        foreach ($queries as $index => $query) {
            $column = $columns[$index];
            $hour = $this->hourExpression($column);

            $rows = $query
                ->where($column, '>=', $fromUtc)
                ->where($column, '<', $toUtc)
                ->selectRaw("{$hour} AS hour, COUNT(*) AS total")
                ->groupBy('hour')
                ->pluck('total', 'hour');

            foreach ($rows as $hourUtc => $total) {
                $date = CarbonImmutable::createFromFormat('!Y-m-d H', (string) $hourUtc, 'UTC')
                    ->setTimezone(self::TIMEZONE)
                    ->toDateString();

                if (array_key_exists($date, $days)) {
                    $days[$date] += (int) $total;
                }
            }
        }

        return [
            'days' => $days,
            'total' => array_sum($days),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ];
    }

    /** "2026-11-12 21" — the UTC date and hour of a timestamp column. */
    private function hourExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m-%d %H', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM-DD HH24')",
            default => "DATE_FORMAT({$column}, '%Y-%m-%d %H')",
        };
    }

    private function version(int $userId): int
    {
        return (int) Cache::get($this->versionKey($userId), 0);
    }

    private function versionKey(int $userId): string
    {
        return "activity-heatmap-version:{$userId}";
    }
}
