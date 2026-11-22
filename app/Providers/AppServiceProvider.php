<?php

namespace App\Providers;

use App\Models\Review;
use App\Models\WatchHistory;
use App\Services\YearStatsService;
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
    }
}
