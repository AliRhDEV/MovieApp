<?php

namespace Tests\Feature;

use App\Services\MovieApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery\Exception\InvalidCountException;
use Tests\TestCase;

/** S4-07 FR-5: every failed TMDB call leaves one structured warning that the production alert counts. */
class TmdbFailureLogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.token' => 'secret-test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);
        Cache::flush();
        Log::spy();
    }

    /** @return list<array> the context of every «TMDB request failed» warning */
    private function failures(): array
    {
        $calls = [];

        try {
            Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context = []) use (&$calls) {
                if ($message === 'TMDB request failed') {
                    $calls[] = $context;
                }

                return true;
            });
        } catch (InvalidCountException) {
            return []; // no warning at all
        }

        return $calls;
    }

    public function test_a_server_error_is_logged_with_path_and_status(): void
    {
        Http::fake(['api.themoviedb.org/3/search/movie*' => Http::response(['status_message' => 'oops'], 503)]);

        try {
            app(MovieApiService::class)->searchMovies('alice@example.test secret search');
            $this->fail('The 503 should still be thrown when there is no stale copy.');
        } catch (RequestException) {
        }

        $this->assertSame([['path' => 'search/movie', 'status' => 503]], $this->failures());
    }

    public function test_a_wrong_token_is_logged(): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response(['status_message' => 'Invalid API key'], 401)]);

        try {
            app(MovieApiService::class)->getMovieDetails(603);
        } catch (RequestException) {
        }

        $this->assertSame([['path' => 'movie/603', 'status' => 401]], $this->failures());
    }

    public function test_a_connection_failure_is_logged(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        try {
            app(MovieApiService::class)->discoverMovies(['genre' => 28]);
        } catch (ConnectionException) {
        }

        $this->assertSame([['path' => 'discover/movie', 'status' => 'connection error']], $this->failures());
    }

    public function test_a_failed_request_in_a_pool_is_logged(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/1/recommendations*' => Http::response(['results' => []]),
            'api.themoviedb.org/3/movie/2/recommendations*' => Http::response([], 500),
        ]);

        app(MovieApiService::class)->poolGet([
            'one' => ['path' => 'movie/1/recommendations'],
            'two' => ['path' => 'movie/2/recommendations'],
        ]);

        $this->assertSame([['path' => 'movie/2/recommendations', 'status' => 500]], $this->failures());
    }

    public function test_success_and_404_are_not_logged_as_failures(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/404404*' => Http::response(['status_code' => 34], 404),
            'api.themoviedb.org/3/movie/603*' => Http::response(['id' => 603, 'title' => 'The Matrix', 'overview' => 'x']),
        ]);

        app(MovieApiService::class)->getMovieDetails(603);
        try {
            app(MovieApiService::class)->getMovieDetails(404404);
        } catch (RequestException) {
        }

        $this->assertSame([], $this->failures());
    }

    public function test_ac4_no_personal_data_or_token_in_the_log_line(): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response([], 500)]);

        try {
            app(MovieApiService::class)->searchMovies('bob@example.test');
        } catch (RequestException) {
        }

        $logged = json_encode($this->failures());
        $this->assertStringNotContainsString('example.test', $logged);
        $this->assertStringNotContainsString('secret-test-token', $logged);
        $this->assertStringNotContainsString('query', $logged);
    }
}
