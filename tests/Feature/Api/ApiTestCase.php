<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Shared set-up for the public API tests (S4-06): TMDB is always faked. */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.token' => 'test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);
        Cache::flush();
    }

    protected function movieJson(int $id, string $title): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'overview' => 'An overview.',
            'release_date' => '2010-07-15',
            'runtime' => 148,
            'poster_path' => '/poster.jpg',
            'vote_average' => 8.37,
            'original_language' => 'en',
            'genres' => [['id' => 28, 'name' => 'Action']],
            'credits' => ['cast' => [], 'crew' => []],
            'videos' => ['results' => []],
            'recommendations' => ['results' => []],
        ];
    }

    protected function fakeTmdb(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response($this->movieJson(27205, 'Inception')),
            'api.themoviedb.org/3/movie/157336*' => Http::response($this->movieJson(157336, 'Interstellar')),
            'api.themoviedb.org/3/movie/999999999*' => Http::response(['status_message' => 'Not found'], 404),
            'api.themoviedb.org/3/search/movie*' => Http::response([
                'page' => 1,
                'total_pages' => 3,
                'total_results' => 41,
                'results' => [
                    ['id' => 27205, 'title' => 'Inception', 'release_date' => '2010-07-15', 'poster_path' => '/i.jpg', 'vote_average' => 8.4, 'overview' => 'Dreams.'],
                    ['id' => 157336, 'title' => 'Interstellar', 'release_date' => '', 'poster_path' => null, 'vote_average' => 8.6, 'overview' => 'Space.'],
                ],
            ]),
        ]);
    }

    /** Headers for a real token, as an outside client would send them. */
    protected function bearer(string $plainToken): array
    {
        return ['Authorization' => 'Bearer '.$plainToken, 'Accept' => 'application/json'];
    }
}
