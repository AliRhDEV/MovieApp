<?php

namespace Tests\Feature;

use App\Services\MovieApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * S3-40: MovieApiService::get() caches successful TMDB responses, serves a stale
 * copy when TMDB is down, never caches errors, and tmdb:cache-clear forgets everything.
 */
class TmdbCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.token' => 'test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);
    }

    public function test_repeated_movie_details_request_hits_tmdb_once(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response(['id' => 27205, 'title' => 'Inception'], 200),
        ]);

        $service = app(MovieApiService::class);
        $service->getMovieDetails(27205);
        $service->getMovieDetails(27205);

        Http::assertSentCount(1);
    }

    public function test_different_search_pages_are_cached_separately(): void
    {
        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['results' => [], 'total_pages' => 5, 'total_results' => 0], 200),
        ]);

        $service = app(MovieApiService::class);
        $service->searchMovies('dune', 1);
        $service->searchMovies('dune', 2);

        Http::assertSentCount(2);
    }

    public function test_server_error_with_no_stale_copy_throws_and_caches_nothing(): void
    {
        Http::fake(['api.themoviedb.org/3/movie/999*' => Http::response([], 500)]);

        $service = app(MovieApiService::class);

        $thrown = 0;
        foreach ([1, 2] as $attempt) {
            try {
                $service->getMovieDetails(999);
            } catch (RequestException) {
                $thrown++;
            }
        }

        $this->assertSame(2, $thrown, 'A 500 with no stale copy should propagate every time, not just the first.');
        Http::assertSentCount(2); // the failure itself was never cached.
    }

    public function test_stale_copy_is_served_when_tmdb_goes_down_after_expiry(): void
    {
        // One endpoint, two calls: up the first time, down the second (a single Http::fake()
        // registration, since a later Http::fake() call can't override an earlier wildcard stub).
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::sequence()
                ->push(['id' => 27205, 'title' => 'Inception'], 200)
                ->push([], 500),
        ]);

        $service = app(MovieApiService::class);
        $first = $service->getMovieDetails(27205);
        $this->assertSame('Inception', $first['title']);

        // Past the 24h "details" TTL, but still within the 7-day stale window.
        $this->travel(25)->hours();

        // One line for the failed call (S4-07 FR-5), one for serving the stale copy.
        Log::shouldReceive('warning')->once()->with('TMDB request failed', \Mockery::type('array'));
        Log::shouldReceive('warning')->once()->with('TMDB unavailable, served a stale cached response.', \Mockery::type('array'));

        $second = $service->getMovieDetails(27205);
        $this->assertSame('Inception', $second['title']);
        Http::assertSentCount(2); // the second call really did go out and really did fail.
    }

    public function test_cache_is_keyed_by_the_language_sent_to_tmdb(): void
    {
        Http::fake(fn ($request) => Http::response(['id' => 1, 'name' => $request['language']], 200));
        app()->setLocale('ar');

        $service = app(MovieApiService::class);

        $this->assertSame('en-US', $service->inLocale('en')->getPerson(1)['name']);
        $this->assertSame('ar-LB', $service->getPerson(1)['name']);
        Http::assertSentCount(2);
    }

    public function test_not_found_is_never_cached(): void
    {
        Http::fake(['api.themoviedb.org/3/movie/404404*' => Http::response(['status_code' => 34], 404)]);

        $service = app(MovieApiService::class);

        foreach ([1, 2] as $attempt) {
            try {
                $service->getMovieDetails(404404);
            } catch (RequestException) {
            }
        }

        Http::assertSentCount(2);
    }

    public function test_cache_clear_command_forces_a_fresh_tmdb_call(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response(['id' => 27205, 'title' => 'Inception'], 200),
        ]);

        $service = app(MovieApiService::class);
        $service->getMovieDetails(27205);
        Http::assertSentCount(1);

        $this->artisan('tmdb:cache-clear')->assertExitCode(0);

        $service->getMovieDetails(27205);
        Http::assertSentCount(2);
    }

    public function test_cache_clear_also_works_on_a_store_without_tag_support(): void
    {
        // The array store (used in tests by default, BR-2) supports tags; production's
        // database store does not, so this exercises the key-registry fallback (FR-5).
        config(['cache.default' => 'database']);

        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response(['id' => 27205, 'title' => 'Inception'], 200),
        ]);

        $service = app(MovieApiService::class);
        $this->assertFalse(MovieApiService::usesTaggableStore());

        $service->getMovieDetails(27205);
        Http::assertSentCount(1);

        $this->artisan('tmdb:cache-clear')->assertExitCode(0);

        $service->getMovieDetails(27205);
        Http::assertSentCount(2);
    }
}
