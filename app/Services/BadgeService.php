<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\MovieList;
use App\Models\User;
use App\Notifications\BadgeEarnedNotification;
use Illuminate\Support\Facades\DB;

class BadgeService
{
    /** Evaluate only the rules associated with this activity. */
    public function evaluate(User $user, string $trigger, bool $notify = true): void
    {
        if ($user->is_blocked) {
            return;
        }

        $rules = config('badges', []);
        $keys = array_keys(array_filter($rules, fn ($rule) => $rule['trigger'] === $trigger));
        if ($keys === []) {
            return;
        }

        foreach (Badge::whereIn('key', $keys)->get() as $badge) {
            if ($this->progress($user, $badge->key) < $rules[$badge->key]['target']) {
                continue;
            }

            $time = now();
            $inserted = DB::table('user_badges')->insertOrIgnore([
                'user_id' => $user->id,
                'badge_id' => $badge->id,
                'awarded_at' => $time,
                'created_at' => $time,
                'updated_at' => $time,
            ]);
            if ($inserted && $notify) {
                $user->notify(new BadgeEarnedNotification($badge));
            }
        }
    }

    /** Each rule uses one aggregate query, also used for owner-only progress. */
    public function progress(User $user, string $key): int
    {
        return match ($key) {
            'first_review', 'critic_10' => $user->reviews()->where('is_hidden', false)->count(),
            'watcher_10', 'watcher_50' => $user->watchHistory()->distinct()->count('movie_id'),
            'curator' => MovieList::where('user_id', $user->id)->where('is_public', true)
                ->has('items', '>=', 5)->count(),
            'popular_5', 'popular_25' => $user->followers()->count(),
            'host' => $user->hostedMovieNights()->where('status', 'confirmed')->count(),
            'talker' => $user->discussionMessages()->count(),
            'explorer' => DB::table('watch_history')
                ->join('movie_genre', 'movie_genre.movie_id', '=', 'watch_history.movie_id')
                ->where('watch_history.user_id', $user->id)
                ->distinct()->count('movie_genre.genre_id'),
            default => 0,
        };
    }

    /** One pass per user and rule; backfill never generates notifications. */
    public function backfill(User $user): void
    {
        foreach (array_unique(array_column(config('badges'), 'trigger')) as $trigger) {
            $this->evaluate($user, $trigger, false);
        }
    }
}
