<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\MovieApiService;
use Illuminate\Support\Facades\Http;
use Tests\Fixtures\FixtureMovieApiService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('e2e')) {
            $this->app->bind(MovieApiService::class, FixtureMovieApiService::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('e2e')) {
            Http::preventStrayRequests();
        }
    }
}
