<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use App\Services\MovieApiService;
use Illuminate\Support\Facades\Http;
use Tests\Fixtures\FixtureMovieApiService;
use Tests\TestCase;

class FixtureMovieApiServiceTest extends TestCase
{
    public function test_search_returns_matching_movies_without_http(): void
    {
        Http::preventStrayRequests();

        $service = new FixtureMovieApiService;
        $result = $service->searchMovies('inception');

        $this->assertSame(1, $result['page']);
        $this->assertSame(1, $result['total_results']);
        $this->assertSame(27205, $result['results'][0]['id']);
        $this->assertContains(878, $result['results'][0]['genre_ids']);
        $this->assertSame(
            [],
            $service->searchMovies('Inception', year: 2020)['results']
        );

        Http::assertNothingSent();
    }

    public function test_details_have_the_fields_used_by_the_application(): void
    {
        Http::preventStrayRequests();

        $service = new FixtureMovieApiService;

        foreach ([27205, 157336, 238] as $id) {
            $movie = $service->getMovieDetails($id);

            $this->assertSame($id, $movie['id']);

            foreach ([
                'title', 'overview', 'release_date', 'runtime',
                'genres', 'credits', 'videos', 'recommendations',
            ] as $field) {
                $this->assertArrayHasKey($field, $movie);
            }
        }

        Http::assertNothingSent();
    }

    public function test_discovery_filters_and_pagination_work(): void
    {
        $service = new FixtureMovieApiService;

        $result = $service->discoverMovies([
            'genre' => 878,
            'sort' => 'vote_average.desc',
        ]);

        $this->assertSame(
            [157336, 27205],
            array_column($result['results'], 'id')
        );

        $this->assertSame(
            [],
            $service->discoverMovies(['page' => 2])['results']
        );
    }

    public function test_upcoming_and_person_responses_need_no_http(): void
    {
        Http::preventStrayRequests();

        $service = new FixtureMovieApiService;
        $upcoming = $service->upcomingMovies();

        $this->assertArrayHasKey('results', $upcoming);
        $this->assertArrayHasKey('total_pages', $upcoming);

        foreach ($upcoming['results'] as $movie) {
            $this->assertGreaterThan(
                now()->toDateString(),
                $movie['release_date']
            );
        }

        $person = $service->getPerson(6193);

        $this->assertSame(6193, $person['id']);
        $this->assertSame('Leonardo DiCaprio', $person['name']);
        $this->assertArrayHasKey('cast', $person['movie_credits']);
        $this->assertArrayHasKey('crew', $person['movie_credits']);

        Http::assertNothingSent();
    }

    public function test_local_environment_uses_the_real_service(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        (new AppServiceProvider($this->app))->register();

        $this->assertSame(
            MovieApiService::class,
            get_class($this->app->make(MovieApiService::class))
        );
    }

    public function test_e2e_environment_binds_the_fixture_service(): void
    {
        $this->app->detectEnvironment(fn () => 'e2e');

        (new AppServiceProvider($this->app))->register();

        $this->assertInstanceOf(
            FixtureMovieApiService::class,
            $this->app->make(MovieApiService::class)
        );
    }
}
