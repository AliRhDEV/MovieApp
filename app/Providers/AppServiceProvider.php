<?php

namespace App\Providers;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\MovieNight;
use App\Models\Review;
use App\Models\WatchHistory;
use App\Services\ActivityHeatmapService;
use App\Services\YearStatsService;
use App\Support\MovieNightStatus;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // «My year in movies» (S3-21): a new watch or a written, edited or deleted review
        // makes the member's cached yearly numbers out of date.
        $forgetYearStats = fn (WatchHistory|Review $model) => app(YearStatsService::class)->forget((int) $model->user_id);
        WatchHistory::created($forgetYearStats);
        WatchHistory::deleted($forgetYearStats);
        Review::saved($forgetYearStats);
        Review::deleted($forgetYearStats);

        // Activity heatmap (S3-25): watches, reviews (incl. hide/unhide) and lists change the day counts.
        $forgetHeatmap = fn (WatchHistory|Review|MovieList $model) => app(ActivityHeatmapService::class)->forget((int) $model->user_id);
        WatchHistory::created($forgetHeatmap);
        WatchHistory::deleted($forgetHeatmap);
        Review::saved($forgetHeatmap);
        Review::deleted($forgetHeatmap);
        MovieList::saved($forgetHeatmap);
        MovieList::deleted($forgetHeatmap);

        // The selected movie FK becomes null when the movie is deleted; reopen
        // confirmed nights so their remaining candidates can be voted on again.
        Movie::deleting(function (Movie $movie) {
            MovieNight::query()
                ->where('selected_movie_id', $movie->id)
                ->where('status', MovieNightStatus::CONFIRMED)
                ->update([
                    'selected_movie_id' => null,
                    'status' => MovieNightStatus::VOTING,
                    'voting_closes_at' => null,
                ]);
        });
    }
}
