<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * S4-24: actor connections. TMDB is faked with a tiny film world:
 *   1 Zendaya -- Homecoming (10) -- 2 Keaton -- Birdman (20) -- 3 Pacino      (two movies apart)
 *   4 Loner has no movie with anyone.
 * Around that sit films that must be ignored: too few votes (30), adult (31), and a movie where the link is billed 16th (32).
 */
class ConnectionsTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $people = [];

    /** @var array<int, array{title: string, votes: int, adult: bool, cast: array<int, int>}> */
    private array $movies = [];

    /** @var array<int, array<int, int>> movies a person's own credits leave out although the movie's cast lists them */
    private array $hiddenCredits = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.token' => 'test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);

        $this->people = [1 => 'Zendaya', 2 => 'Michael Keaton', 3 => 'Al Pacino', 4 => 'Lone Wolf'];
        $this->movies = [
            10 => ['title' => 'Spider-Man: Homecoming', 'votes' => 9000, 'adult' => false, 'cast' => [1, 2]],
            20 => ['title' => 'Birdman', 'votes' => 8000, 'adult' => false, 'cast' => [2, 3]],
            30 => ['title' => 'Small Film', 'votes' => 12, 'adult' => false, 'cast' => [1, 3]],
            31 => ['title' => 'Adult Film', 'votes' => 5000, 'adult' => true, 'cast' => [1, 3]],
        ];
    }

    private function fakeTmdb(): void
    {
        Http::fake(function (Request $request) {
            if (! preg_match('#/3/(person|movie)/(\d+)(/movie_credits|/credits)?#', $request->url(), $m)) {
                return Http::response([], 404);
            }

            [, $kind, $id, $suffix] = $m + [3 => ''];
            $id = (int) $id;

            if ($kind === 'person' && $suffix === '/movie_credits') {
                $cast = [];
                foreach ($this->movies as $movieId => $movie) {
                    if (in_array($id, $movie['cast'], true) && ! in_array($movieId, $this->hiddenCredits[$id] ?? [], true)) {
                        $cast[] = ['id' => $movieId, 'title' => $movie['title'], 'vote_count' => $movie['votes'], 'adult' => $movie['adult'],
                            'popularity' => 100 - $movieId, 'poster_path' => '/m'.$movieId.'.jpg'];
                    }
                }

                return Http::response(['id' => $id, 'cast' => $cast, 'crew' => []]);
            }

            if ($kind === 'movie' && $suffix === '/credits') {
                $movie = $this->movies[$id] ?? null;

                return $movie === null ? Http::response([], 404) : Http::response(['id' => $id, 'cast' => array_map(
                    fn ($personId, $order) => ['id' => $personId, 'name' => $this->people[$personId] ?? "Extra {$personId}", 'order' => $order,
                        'adult' => false, 'popularity' => 50 - $personId, 'profile_path' => '/p'.$personId.'.jpg'],
                    $movie['cast'], array_keys($movie['cast']),
                )]);
            }

            if ($kind === 'person') {
                return isset($this->people[$id])
                    ? Http::response(['id' => $id, 'name' => $this->people[$id], 'profile_path' => '/p'.$id.'.jpg', 'known_for_department' => 'Acting'])
                    : Http::response(['status_message' => 'not found'], 404);
            }

            return isset($this->movies[$id])
                ? Http::response(['id' => $id, 'title' => $this->movies[$id]['title'], 'poster_path' => '/m'.$id.'.jpg'])
                : Http::response(['status_message' => 'not found'], 404);
        });
    }

    private function tmdbCalls(): int
    {
        return count(Http::recorded());
    }

    private function path(int $from, int $to, ?User $as = null)
    {
        return $this->actingAs($as ?? User::factory()->create())->getJson(route('connections.path', ['from' => $from, 'to' => $to]));
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get('/connections')->assertRedirect(route('login'));
        $this->getJson('/connections/path?from=1&to=3')->assertUnauthorized();
        $this->getJson('/connections/explore/1')->assertUnauthorized();
    }

    public function test_the_page_has_two_pickers_and_the_tmdb_attribution(): void
    {
        $this->actingAs(User::factory()->create())->get(route('connections.index'))
            ->assertOk()
            ->assertSee('data-connections', false)
            ->assertSee(route('connections.path'), false)
            ->assertSee(route('connections.explore', ['tmdbId' => 0]), false)
            ->assertSee('TMDB');
    }

    public function test_a_shared_link_hands_both_ids_and_names_to_the_page(): void
    {
        $this->fakeTmdb();

        $this->actingAs(User::factory()->create())->get(route('connections.index', ['from' => 1, 'to' => 3]))
            ->assertOk()
            ->assertSee('data-from="1"', false)
            ->assertSee('data-to="3"', false)
            ->assertSee('data-from-name="Zendaya"', false)
            ->assertSee('data-to-name="Al Pacino"', false);
    }

    public function test_the_page_rejects_a_link_with_a_bad_id(): void
    {
        $this->actingAs(User::factory()->create())->get(route('connections.index', ['from' => 'abc']))->assertSessionHasErrors('from');
    }

    public function test_fr2_finds_the_chain_between_two_people(): void
    {
        $this->fakeTmdb();

        $response = $this->path(1, 3)->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('degrees', 2)
            ->assertJsonPath('from.title', 'Zendaya')
            ->assertJsonPath('to.title', 'Al Pacino');

        $path = $response->json('path');
        $this->assertSame(['person', 'movie', 'person', 'movie', 'person'], array_column($path, 'type'));
        $this->assertSame([1, 10, 2, 20, 3], array_column($path, 'id'));
        $this->assertSame(['Zendaya', 'Spider-Man: Homecoming', 'Michael Keaton', 'Birdman', 'Al Pacino'], array_column($path, 'title'));
        $this->assertSame('/people/1', $path[0]['url']);
        $this->assertSame('/movies/10', $path[1]['url']);
        $this->assertSame('https://image.tmdb.org/t/p/w185/m10.jpg', $path[1]['image']);
    }

    public function test_the_chain_ignores_unpopular_adult_and_low_billed_links(): void
    {
        $this->fakeTmdb();
        // Movie 32 lists both Zendaya and Pacino, but Pacino is billed 16th, beyond the 15 top-billed actors,
        // and his own credits leave the movie out: only the cast list could link them, and it stops at 15.
        $this->movies[32] = ['title' => 'Crowded Cast', 'votes' => 7000, 'adult' => false, 'cast' => [...range(100, 114), 3, 1]];
        $this->hiddenCredits[3] = [32];

        $path = $this->path(1, 3)->assertOk()->json('path');

        $this->assertSame([1, 10, 2, 20, 3], array_column($path, 'id'));
        $this->assertNotContains(30, array_column($path, 'id'));
        $this->assertNotContains(31, array_column($path, 'id'));
        $this->assertNotContains(32, array_column($path, 'id'));
    }

    public function test_the_other_direction_gives_the_same_chain_reversed(): void
    {
        $this->fakeTmdb();

        $forward = $this->path(1, 3)->json('path');
        $backward = $this->path(3, 1)->assertJsonPath('from.title', 'Al Pacino')->json('path');

        $this->assertSame(array_column($forward, 'id'), array_reverse(array_column($backward, 'id')));
    }

    public function test_ac2_people_without_a_link_are_not_found(): void
    {
        $this->fakeTmdb();

        $this->path(1, 4)->assertOk()
            ->assertJsonPath('found', false)
            ->assertJsonPath('degrees', 0)
            ->assertJsonPath('path', [])
            ->assertJsonPath('message', 'No connection found within 6 steps.');
    }

    public function test_ac3_the_same_person_twice_is_refused(): void
    {
        $this->fakeTmdb();

        $this->path(1, 1)->assertStatus(422)->assertJsonValidationErrors('to');
        $this->assertSame(0, $this->tmdbCalls());
    }

    public function test_bad_ids_are_refused_without_calling_tmdb(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();

        foreach ([[null, 3], [1, null], ['x', 3], [0, 3], [1, -2], [1, 1.5]] as [$from, $to]) {
            $this->actingAs($user)->getJson(route('connections.path', array_filter(['from' => $from, 'to' => $to], fn ($v) => $v !== null)))
                ->assertStatus(422);
        }

        $this->assertSame(0, $this->tmdbCalls());
    }

    public function test_ac4_a_found_pair_asked_again_in_either_order_makes_no_tmdb_call(): void
    {
        $this->fakeTmdb();

        $this->path(1, 3)->assertJsonPath('found', true);
        $before = $this->tmdbCalls();
        $this->assertGreaterThan(0, $before);

        $this->path(1, 3)->assertJsonPath('found', true);
        $this->path(3, 1)->assertJsonPath('found', true);

        $this->assertSame($before, $this->tmdbCalls());
    }

    public function test_a_pair_that_was_not_found_is_remembered_for_a_while(): void
    {
        $this->fakeTmdb();

        $this->path(1, 4)->assertJsonPath('found', false);
        $before = $this->tmdbCalls();

        $this->path(4, 1)->assertJsonPath('found', false);

        $this->assertSame($before, $this->tmdbCalls());
    }

    public function test_the_search_only_reads_from_tmdb_and_stays_inside_the_budget(): void
    {
        $this->fakeTmdb();

        $this->path(1, 3)->assertOk();

        // Every call is a GET to one of the credits endpoints, a person or a movie page.
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && str_starts_with($request->url(), 'https://api.themoviedb.org/3/'));
        $this->assertLessThanOrEqual(600 + 5, $this->tmdbCalls());
    }

    public function test_an_unknown_person_is_a_404(): void
    {
        $this->fakeTmdb();

        $this->path(1, 999)->assertNotFound()->assertJsonPath('message', 'This person could not be found.');
    }

    public function test_a_tmdb_outage_is_a_calm_503_and_not_a_missing_connection(): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response([], 500)]);

        $this->path(1, 3)->assertStatus(503)->assertJsonPath('message', 'Movie data is temporarily unavailable. Please try again later.');
    }

    public function test_the_path_endpoint_allows_ten_requests_a_minute(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->getJson(route('connections.path', ['from' => 1, 'to' => 3]))->assertOk();
        }

        $this->actingAs($user)->getJson(route('connections.path', ['from' => 1, 'to' => 3]))->assertStatus(429);
    }

    public function test_fr4_explore_lists_co_stars_by_number_of_shared_movies(): void
    {
        $this->fakeTmdb();
        // Zendaya also made movie 11 with Keaton and ten newcomers.
        $this->movies[11] = ['title' => 'Second Film', 'votes' => 300, 'adult' => false, 'cast' => [1, 2, ...range(200, 209)]];

        $response = $this->actingAs(User::factory()->create())->getJson(route('connections.explore', ['tmdbId' => 1]))
            ->assertOk()
            ->assertJsonPath('center.title', 'Zendaya')
            ->assertJsonPath('center.url', '/people/1');

        $nodes = $response->json('nodes');
        $this->assertLessThanOrEqual(15, count($nodes));
        $this->assertSame(2, $nodes[0]['id']);
        $this->assertSame(2, $nodes[0]['count']);
        $this->assertEqualsCanonicalizing([10, 11], array_column($nodes[0]['shared'], 'id'));
        $this->assertNotContains(1, array_column($nodes, 'id'));
        $this->assertSame('/movies/10', collect($nodes[0]['shared'])->firstWhere('id', 10)['url']);
    }

    public function test_explore_never_shows_more_than_fifteen_co_stars(): void
    {
        $this->fakeTmdb();
        $this->movies[11] = ['title' => 'Big Cast', 'votes' => 300, 'adult' => false, 'cast' => [1, ...range(300, 313)]];
        $this->movies[12] = ['title' => 'Other Big Cast', 'votes' => 300, 'adult' => false, 'cast' => [1, ...range(400, 413)]];

        $nodes = $this->actingAs(User::factory()->create())->getJson(route('connections.explore', ['tmdbId' => 1]))->assertOk()->json('nodes');

        $this->assertCount(15, $nodes);
    }

    public function test_explore_skips_unpopular_and_adult_movies(): void
    {
        $this->fakeTmdb();

        $ids = array_column($this->actingAs(User::factory()->create())->getJson(route('connections.explore', ['tmdbId' => 1]))->assertOk()->json('nodes'), 'id');

        // Only Keaton shares a counted movie (Homecoming); Pacino shares only the small and the adult film.
        $this->assertSame([2], $ids);
    }

    public function test_explore_validates_the_id_and_handles_unknown_people(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/connections/explore/abc')->assertNotFound();
        $this->actingAs($user)->getJson(route('connections.explore', ['tmdbId' => 999]))->assertNotFound();
    }

    public function test_explore_allows_twenty_requests_a_minute(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($user)->getJson(route('connections.explore', ['tmdbId' => 1]))->assertOk();
        }

        $this->actingAs($user)->getJson(route('connections.explore', ['tmdbId' => 1]))->assertStatus(429);
    }

    public function test_the_pickers_can_ask_the_suggestions_for_up_to_eight_people(): void
    {
        $rows = array_map(fn ($i) => ['id' => 500 + $i, 'name' => "Nora Actor {$i}", 'known_for_department' => 'Acting', 'profile_path' => '/n'.$i.'.jpg'], range(1, 10));
        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['results' => []]),
            'api.themoviedb.org/3/search/person*' => Http::response(['results' => $rows]),
        ]);
        $user = User::factory()->create();

        $this->assertCount(3, $this->actingAs($user)->getJson(route('search.suggest', ['q' => 'nora']))->json('people'));
        $this->assertCount(8, $this->actingAs($user)->getJson(route('search.suggest', ['q' => 'nora', 'limit' => 8]))->json('people'));
        $this->actingAs($user)->getJson(route('search.suggest', ['q' => 'nora', 'limit' => 9]))->assertStatus(422);
    }

    public function test_a_person_page_links_to_their_connections(): void
    {
        Http::fake(['api.themoviedb.org/3/person/*' => Http::response([
            'id' => 1, 'name' => 'Zendaya', 'known_for_department' => 'Acting', 'profile_path' => '/p1.jpg', 'movie_credits' => ['cast' => [], 'crew' => []],
        ])]);

        $this->actingAs(User::factory()->create())->get('/people/1')
            ->assertOk()
            ->assertSee(route('connections.index', ['from' => 1]), false);
    }
}
