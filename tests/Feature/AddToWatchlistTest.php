<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AddToWatchlistTest extends TestCase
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

    private function movieJson(int $id, string $title): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'overview' => 'An overview.',
            'release_date' => '2010-07-15',
            'runtime' => 148,
            'poster_path' => null,
            'vote_average' => 8.4,
            'original_language' => 'en',
            'genres' => [['id' => 28, 'name' => 'Action']],
            'genre_ids' => [28],
            'credits' => ['cast' => [], 'crew' => []],
            'videos' => ['results' => []],
            'recommendations' => ['results' => []],
        ];
    }

    private function fakeTmdb(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response($this->movieJson(27205, 'Inception')),
            'api.themoviedb.org/3/movie/693134*' => Http::response($this->movieJson(693134, 'Dune: Part Two')),
            'api.themoviedb.org/3/movie/999999999*' => Http::response(['status_message' => 'Not found'], 404),
            'api.themoviedb.org/3/search/movie*' => Http::response([
                'page' => 1,
                'total_pages' => 1,
                'total_results' => 2,
                'results' => [
                    $this->movieJson(693134, 'Dune: Part Two'),
                    $this->movieJson(27205, 'Inception'),
                ],
            ]),
        ]);
    }

    private function inception(): Movie
    {
        return Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
    }

    private function add(User $user, int $tmdbId, ?string $from = null)
    {
        return $this->actingAs($user)
            ->from($from ?? route('movies.show', $tmdbId))
            ->post(route('watchlist.store'), ['tmdb_id' => $tmdbId]);
    }

    public function test_member_adds_a_movie_from_its_page(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();
        $movie = $this->inception();

        $this->add($user, 27205)
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHas('watchlist_status', 'Added "Inception" to your watchlist.');

        $this->assertDatabaseHas('watchlist_items', ['user_id' => $user->id, 'movie_id' => $movie->id]);

        $this->actingAs($user)->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('In your watchlist');
    }

    public function test_adding_the_same_movie_twice_keeps_one_row(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();
        $this->inception();

        $this->add($user, 27205);
        $this->add($user, 27205)
            ->assertSessionHas('watchlist_status', '"Inception" is already in your watchlist.');

        $this->assertSame(1, $user->watchlistItems()->count());
    }

    public function test_unknown_tmdb_id_adds_nothing(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();

        $this->add($user, 999999999)
            ->assertSessionHas('watchlist_error', 'This movie could not be found.');

        $this->assertDatabaseCount('movies', 0);
        $this->assertDatabaseCount('watchlist_items', 0);
    }

    public function test_tmdb_outage_shows_a_friendly_error(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('TMDB is down')]);
        $user = User::factory()->create();

        $this->add($user, 693134)
            ->assertSessionHas('watchlist_error', 'The movie could not be added right now. Please try again later.');

        $this->assertDatabaseCount('watchlist_items', 0);
    }

    public function test_adding_from_search_saves_the_movie_once_and_keeps_the_query_string(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();
        $from = route('movies.index', ['query' => 'dune', 'page' => 1]);

        $this->add($user, 693134, $from)->assertRedirect($from);

        $this->assertSame(1, Movie::where('tmdb_id', 693134)->count());
        $this->assertSame(1, $user->watchlistItems()->count());

        // Second add: the movie is already saved, so TMDB is not called again.
        $this->add($user, 693134, $from);
        Http::assertSentCount(1);
    }

    public function test_member_removes_a_movie_and_the_movie_row_is_kept(): void
    {
        $user = User::factory()->create();
        $movie = $this->inception();
        $user->watchlistItems()->create(['movie_id' => $movie->id]);

        $this->actingAs($user)
            ->from(route('movies.show', 27205))
            ->delete(route('watchlist.remove', ['tmdbId' => 27205]))
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHas('watchlist_status', 'Removed "Inception" from your watchlist.');

        $this->assertDatabaseCount('watchlist_items', 0);
        $this->assertDatabaseHas('movies', ['id' => $movie->id]);
    }

    public function test_removing_a_movie_that_is_not_in_the_watchlist_is_harmless(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('movies.index'))
            ->delete(route('watchlist.remove', ['tmdbId' => 27205]))
            ->assertRedirect(route('movies.index'))
            ->assertSessionHas('watchlist_status', 'This movie was not in your watchlist.');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->post(route('watchlist.store'), ['tmdb_id' => 27205])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('watchlist_items', 0);
    }

    public function test_invalid_tmdb_id_fails_validation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('watchlist.store'), ['tmdb_id' => 'abc'])
            ->assertSessionHasErrors('tmdb_id');
    }

    public function test_placeholder_is_replaced_by_the_button(): void
    {
        $this->fakeTmdb();

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertDontSee('Watchlist button coming soon')
            ->assertSee('Add to watchlist');
    }

    public function test_search_cards_show_the_state_with_one_query(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();
        $user->watchlistItems()->create(['movie_id' => $this->inception()->id]);

        DB::enableQueryLog();

        $this->actingAs($user)
            ->get(route('movies.index', ['query' => 'dune']))
            ->assertOk()
            ->assertSee('Remove Inception from watchlist')
            ->assertSee('Add Dune: Part Two to watchlist');

        $watchlistQueries = collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_contains($query['query'], 'watchlist_items'));

        $this->assertCount(1, $watchlistQueries);
    }
}
