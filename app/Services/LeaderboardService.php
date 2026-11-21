<?php

namespace App\Services;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LeaderboardService
{
    /** @return Collection<int, object> */
    public function rankings(string $period): Collection
    {
        $from = $this->startOfPeriod($period);

        // Include the period start in the key so a new week/month never reuses old results.
        $key = 'leaderboard:v1:'.$period.':'.($from ?? 'all');

        return Cache::remember($key, now()->addMinutes(10), function () use ($from): Collection {
            return DB::table('users')
                ->join('reviews', function (JoinClause $join) use ($from): void {
                    $join->on('reviews.user_id', '=', 'users.id')
                        ->where('reviews.is_hidden', false);

                    if ($from !== null) {
                        $join->where('reviews.created_at', '>=', $from);
                    }
                })
                ->leftJoin('review_likes', 'review_likes.review_id', '=', 'reviews.id')
                ->where('users.is_blocked', false)
                ->where('users.is_profile_public', true)
                ->where('users.show_activity', true)
                ->groupBy('users.id', 'users.name', 'users.avatar_path')
                ->selectRaw('users.id, users.name, users.avatar_path, COUNT(DISTINCT reviews.id) AS review_count, COUNT(review_likes.id) AS likes_count, COUNT(DISTINCT reviews.id) * 2 + COUNT(review_likes.id) AS score, MIN(reviews.created_at) AS first_review_at')
                ->orderByDesc('score')
                ->orderByDesc('likes_count')
                ->orderBy('first_review_at')
                ->orderBy('users.id')
                ->get();
        });
    }

    private function startOfPeriod(string $period): ?string
    {
        if ($period === 'all') {
            return null;
        }

        $start = now('Asia/Beirut');

        if ($period === 'week') {
            $start->startOfWeek(Carbon::MONDAY);
        } else {
            $start->startOfMonth();
        }

        // Laravel stores review timestamps in UTC.
        return $start->utc()->toDateTimeString();
    }
}
