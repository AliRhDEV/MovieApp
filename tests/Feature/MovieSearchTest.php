<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MovieApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MovieSearchTest extends TestCase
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

    private function fakeResults(int $page = 1, int $totalPages = 1, ?array $results = null): void
    {
        $results ??= [
            ['id' => 27205, 'title' => 'Inception', 'release_date' => '2010-07-15', 'vote_average' => 8.4, 'overview' => 'Dreams.', 'poster_path' => null],
        ];

        Http::fake([
            'api.themoviedb.org/3/*' => Http::response([
                'page' => $page,
                'results' => $results,
                'total_pages' => $totalPages,
                'total_results' => $totalPages * 20,
            ], 200),
        ]);
    }

    private function discover(array $query)
    {
        return $this->actingAs(User::factory()->create())
            ->get(route('movies.index', array_merge(['mode' => 'discover'], $query)));
    }

    public function test_genre_year_and_sort_are_sent_to_tmdb(): void
    {
        $this->fakeResults();

        $this->discover(['genre' => 28, 'year' => 2010, 'sort' => 'popularity.desc'])
            ->assertOk()
            ->assertSee('Inception');

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), '/discover/movie')
            && str_contains($request->url(), 'with_genres=28')
            && str_contains($request->url(), 'primary_release_year=2010')
            && str_contains($request->url(), 'sort_by=popularity.desc')
        );
    }

    public function test_sorting_by_rating_ignores_movies_with_few_votes(): void
    {
        $this->fakeResults();

        $this->discover(['sort' => 'vote_average.desc'])->assertOk();

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), 'sort_by=vote_average.desc')
            && str_contains($request->url(), 'vote_count.gte=' . MovieApiService::MIN_VOTES_FOR_RATING_SORT)
        );
    }

    public function test_newest_first_excludes_unreleased_movies(): void
    {
        $this->fakeResults();

        $this->discover(['sort' => 'primary_release_date.desc'])->assertOk();

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), 'sort_by=primary_release_date.desc')
            && str_contains($request->url(), 'primary_release_date.lte=' . now()->toDateString())
        );
    }

    public function test_requested_page_is_sent_to_tmdb(): void
    {
        $this->fakeResults(page: 3, totalPages: 10);

        $this->discover(['genre' => 28, 'page' => 3])
            ->assertOk()
            ->assertSee('Page 3 of 10');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'page=3'));
    }

    public function test_pagination_links_keep_the_filters(): void
    {
        $this->fakeResults(page: 2, totalPages: 5);

        $response = $this->discover(['genre' => 28, 'year' => 2010, 'sort' => 'vote_average.desc', 'page' => 2])
            ->assertOk();

        $html = html_entity_decode($response->getContent());

        // Both the Previous and Next links must still contain every filter.
        foreach (['page=1', 'page=3'] as $pageParam) {
            $this->assertMatchesRegularExpression(
                '/href="[^"]*' . preg_quote($pageParam, '/') . '[^"]*"/',
                $html
            );
        }
        $this->assertStringContainsString('genre=28', $html);
        $this->assertStringContainsString('year=2010', $html);
        $this->assertStringContainsString('sort=vote_average.desc', $html);
    }

    public function test_search_results_are_paginated_too(): void
    {
        $this->fakeResults(page: 1, totalPages: 4);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.index', ['mode' => 'search', 'query' => 'star']))
            ->assertOk()
            ->assertSee('Page 1 of 4')
            ->assertSee('rel="next"', false);
    }

    public function test_page_count_is_capped_at_tmdbs_limit(): void
    {
        $this->fakeResults(page: 1, totalPages: 40000);

        $this->discover([])->assertOk()->assertSee('Page 1 of 500');
    }

    public function test_invalid_sort_or_page_is_rejected_without_calling_tmdb(): void
    {
        Http::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('movies.index', ['mode' => 'discover', 'sort' => 'title.asc']))
            ->assertSessionHasErrors('sort');

        $this->actingAs($user)
            ->get(route('movies.index', ['mode' => 'discover', 'page' => 501]))
            ->assertSessionHasErrors('page');

        Http::assertNothingSent();
    }

    public function test_no_results_shows_a_friendly_message(): void
    {
        $this->fakeResults(results: []);

        $this->discover(['genre' => 28, 'year' => 1901])
            ->assertOk()
            ->assertSee('No movies found');
    }

    public function test_tmdb_failure_shows_an_error_instead_of_crashing(): void
    {
        Http::fake(['api.themoviedb.org/3/*' => Http::response([], 500)]);

        $this->discover(['genre' => 28])
            ->assertOk()
            ->assertSee('Movies are temporarily unavailable');
    }

    public function test_popular_movies_are_shown_by_default(): void
    {
        $this->fakeResults();

        $this->actingAs(User::factory()->create())
            ->get(route('movies.index'))
            ->assertOk()
            ->assertSee('Popular right now')
            ->assertSee('Inception');

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), '/discover/movie')
            && str_contains($request->url(), 'sort_by=popularity.desc')
        );
    }

    public function test_default_popular_movies_are_paginated(): void
    {
        $this->fakeResults(page: 2, totalPages: 8);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Popular right now')
            ->assertSee('Page 2 of 8');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'page=2'));
    }

    public function test_searching_replaces_the_popular_list(): void
    {
        $this->fakeResults();

        $this->actingAs(User::factory()->create())
            ->get(route('movies.index', ['mode' => 'search', 'query' => 'Inception']))
            ->assertOk()
            ->assertSee('Search results')
            ->assertDontSee('Popular right now');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/search/movie'));
    }

    public function test_tmdb_failure_on_the_default_page_shows_an_error(): void
    {
        Http::fake(['api.themoviedb.org/3/*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.index'))
            ->assertOk()
            ->assertSee('Movies are temporarily unavailable');
    }
}
