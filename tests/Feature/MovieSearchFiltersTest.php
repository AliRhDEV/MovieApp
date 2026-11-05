<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Genres from config/movies.php, and title search combined with filters. */
class MovieSearchFiltersTest extends TestCase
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

    /** Four "batman" search results with different genres, ratings, languages and dates. */
    private function fakeBatmanSearch(int $totalPages = 1): void
    {
        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response([
                'page' => 1,
                'total_pages' => $totalPages,
                'total_results' => 4,
                'results' => [
                    ['id' => 1, 'title' => 'Batman Begins', 'genre_ids' => [28, 80], 'vote_average' => 7.7, 'original_language' => 'en', 'popularity' => 50, 'release_date' => '2005-06-10'],
                    ['id' => 2, 'title' => 'The Dark Knight', 'genre_ids' => [28, 18], 'vote_average' => 8.5, 'original_language' => 'en', 'popularity' => 90, 'release_date' => '2008-07-16'],
                    ['id' => 3, 'title' => 'Batman Animated', 'genre_ids' => [16], 'vote_average' => 6.1, 'original_language' => 'en', 'popularity' => 10, 'release_date' => '1993-12-25'],
                    ['id' => 4, 'title' => 'Batman Ninja', 'genre_ids' => [16, 28], 'vote_average' => 6.3, 'original_language' => 'ja', 'popularity' => 30, 'release_date' => '2018-04-24'],
                ],
            ], 200),
            'api.themoviedb.org/3/discover/movie*' => Http::response([
                'page' => 1, 'total_pages' => 1, 'total_results' => 1,
                'results' => [['id' => 9, 'title' => 'Discovered Movie', 'vote_average' => 7]],
            ], 200),
        ]);
    }

    private function movies(array $query)
    {
        return $this->actingAs(User::factory()->create())->get(route('movies.index', $query));
    }

    // ---------- Genres in one place ----------

    public function test_genre_dropdown_is_built_from_the_config(): void
    {
        $this->fakeBatmanSearch();
        config(['movies.genres' => [28 => 'Action', 99999 => 'Config Only Genre']]);

        $this->movies([])
            ->assertOk()
            ->assertSee('Config Only Genre')
            ->assertSee('value="99999"', false);
    }

    public function test_validation_uses_the_same_config_list(): void
    {
        Http::fake();
        config(['movies.genres' => [28 => 'Action']]);

        $this->movies(['genre' => 28])->assertOk();
        $this->movies(['genre' => 35])->assertSessionHasErrors('genre');
    }

    public function test_unknown_language_or_sort_is_rejected(): void
    {
        Http::fake();

        $this->movies(['language' => 'xx'])->assertSessionHasErrors('language');
        $this->movies(['sort' => 'title.asc'])->assertSessionHasErrors('sort');
        Http::assertNothingSent();
    }

    // ---------- Title + filters together ----------

    public function test_title_and_year_are_both_sent_to_tmdb_search(): void
    {
        $this->fakeBatmanSearch();

        $this->movies(['query' => 'batman', 'year' => 2008])
            ->assertOk()
            ->assertSee('Search results for');

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), '/search/movie')
            && str_contains($request->url(), 'query=batman')
            && str_contains($request->url(), 'primary_release_year=2008')
        );
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/discover/movie'));
    }

    public function test_genre_filter_is_applied_to_search_results(): void
    {
        $this->fakeBatmanSearch();

        $this->movies(['query' => 'batman', 'genre' => 16])
            ->assertOk()
            ->assertSee('Batman Animated')
            ->assertSee('Batman Ninja')
            ->assertDontSee('Batman Begins')
            ->assertDontSee('The Dark Knight')
            ->assertSee('Filters applied to the matching titles on this page');
    }

    public function test_rating_and_language_filters_are_applied_together(): void
    {
        $this->fakeBatmanSearch();

        $this->movies(['query' => 'batman', 'rating' => 7, 'language' => 'en'])
            ->assertOk()
            ->assertSee('Batman Begins')
            ->assertSee('The Dark Knight')
            ->assertDontSee('Batman Animated')
            ->assertDontSee('Batman Ninja');
    }

    public function test_sort_is_applied_to_search_results(): void
    {
        $this->fakeBatmanSearch();

        $this->movies(['query' => 'batman', 'sort' => 'primary_release_date.asc'])
            ->assertOk()
            ->assertSeeInOrder(['Batman Animated', 'Batman Begins', 'The Dark Knight', 'Batman Ninja']);

        $this->movies(['query' => 'batman', 'sort' => 'vote_average.desc'])
            ->assertSeeInOrder(['The Dark Knight', 'Batman Begins', 'Batman Ninja', 'Batman Animated']);
    }

    public function test_without_a_sort_search_keeps_the_best_match_order(): void
    {
        $this->fakeBatmanSearch();

        $this->movies(['query' => 'batman'])
            ->assertOk()
            ->assertSeeInOrder(['Batman Begins', 'The Dark Knight', 'Batman Animated', 'Batman Ninja'])
            ->assertDontSee('Filters applied to the matching titles');
    }

    public function test_when_filters_remove_every_result_a_next_page_link_is_offered(): void
    {
        $this->fakeBatmanSearch(totalPages: 3);

        $this->movies(['query' => 'batman', 'genre' => 99])
            ->assertOk()
            ->assertSee('No movies found')
            ->assertSee('Check the next page of matching titles');
    }

    public function test_filters_without_a_title_use_discover(): void
    {
        $this->fakeBatmanSearch();

        $this->movies(['genre' => 28, 'year' => 2010])
            ->assertOk()
            ->assertSee('Filtered movies')
            ->assertSee('Discovered Movie');

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), '/discover/movie')
            && str_contains($request->url(), 'with_genres=28')
            && str_contains($request->url(), 'primary_release_year=2010')
            && str_contains($request->url(), 'sort_by=popularity.desc')
        );
    }

    public function test_one_form_holds_the_title_and_every_filter(): void
    {
        $this->fakeBatmanSearch();

        $html = $this->movies(['query' => 'batman', 'genre' => 16])->getContent();

        // The title box and the filters submit together, and the filter panel stays open.
        $this->assertSame(1, preg_match_all('/<form method="GET" action="[^"]*\/movies"/', $html));
        $this->assertStringContainsString('name="query" value="batman"', $html);
        $this->assertMatchesRegularExpression('/<details class="filter-panel"\s+open/', $html);
        $this->assertStringContainsString('Clear all', $html);
    }
}
