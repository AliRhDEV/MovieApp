<?php

namespace App\Providers;

use App\Contracts\AiClient;
use App\Models\Movie;
use App\Models\MovieList;
use App\Models\MovieNight;
use App\Models\Review;
use App\Models\WatchHistory;
use App\Services\ActivityHeatmapService;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\OpenAiClient;
use App\Services\MovieApiService;
use App\Services\YearStatsService;
use App\Support\MovieNightStatus;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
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

        // AI provider for the assistant and the review summaries (S4-21 NFR-1).
        // AI provider for the assistant, the review summaries and the actions (S4-21, final defense).
        // Each client is built from ITS OWN section of config/ai.php only.
        $this->app->singleton(AiClient::class, function () {
            $timeout = (int) config('ai.timeout');

            return match (config('ai.provider')) {
                'fake' => new FakeAiClient(configured: false),
                'gemini' => new GeminiClient(
                    config('ai.providers.gemini.api_key'),
                    (string) config('ai.providers.gemini.model'),
                    (string) config('ai.providers.gemini.base_url'),
                    $timeout,
                ),
                default => new OpenAiClient(
                    config('ai.providers.openai.api_key'),
                    (string) config('ai.providers.openai.model'),
                    (string) config('ai.providers.openai.base_url'),
                    $timeout,
                ),
            };
        });

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Two-factor code step (S3-34 FR-2): 5 tries a minute for each pending login, the 6th gets 429.
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)
            ->by('two-factor|'.$request->session()->get('login.id').'|'.$request->ip()));

        // Comments on reviews (S4-01 NFR-2): 20 a minute for each member, the 21st gets 429.
        RateLimiter::for('review-comments', fn (Request $request) => Limit::perMinute(20)
            ->by('review-comments|'.($request->user()?->id ?? $request->ip())));

        // Public API (S4-06 FR-2): 60 requests a minute for each token, the 61st gets 429.
        RateLimiter::for('api-token', fn (Request $request) => Limit::perMinute(60)
            ->by('api-token|'.($request->user()?->currentAccessToken()?->getKey() ?? $request->ip())));

        if ($this->app->environment('e2e')) {
            Http::preventStrayRequests();
        }

        // The signed-in member is loaded with their role name and unread notification count in
        // the same query (User::scopeWithTopBarData), so the top bar adds no queries to a page.
        Auth::provider('eloquent', fn ($app, array $config) => (new EloquentUserProvider($app['hash'], $config['model']))
            ->withQuery(fn (Builder $query) => $query->withTopBarData()));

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
