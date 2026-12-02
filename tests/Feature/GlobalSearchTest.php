<?php

namespace Tests\Feature;

use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\MovieList;
use App\Models\User;
use App\Support\SearchHighlight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** S4-16: global search with suggestions and a results page. */
class GlobalSearchTest extends TestCase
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

    private function fakeTmdb(int $movies = 5, int $people = 5): void
    {
        $movieRows = array_map(fn ($i) => [
            'id' => 1000 + $i, 'title' => "Nolan Movie {$i}", 'release_date' => '2010-07-15', 'poster_path' => '/p'.$i.'.jpg',
        ], $movies > 0 ? range(1, $movies) : []);
        $peopleRows = array_map(fn ($i) => [
            'id' => 2000 + $i, 'name' => "Christopher Nolan {$i}", 'known_for_department' => 'Directing', 'profile_path' => '/n'.$i.'.jpg',
        ], $people > 0 ? range(1, $people) : []);

        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['page' => 1, 'results' => $movieRows, 'total_pages' => 3, 'total_results' => 50]),
            'api.themoviedb.org/3/search/person*' => Http::response(['page' => 1, 'results' => $peopleRows, 'total_pages' => 1, 'total_results' => $people]),
        ]);
    }

    private function suggest(string $q, ?User $as = null)
    {
        return $this->actingAs($as ?? User::factory()->create(['name' => 'Viewer']))->getJson(route('search.suggest', ['q' => $q]));
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get('/search')->assertRedirect(route('login'));
        $this->getJson('/search/suggest?q=nol')->assertUnauthorized();
    }

    public function test_ac1_suggest_returns_five_groups_with_at_most_three_each(): void
    {
        $this->fakeTmdb();
        $owner = User::factory()->create(['name' => 'Viewer']);
        User::factory()->count(4)->sequence(fn ($s) => ['name' => 'Nola '.$s->index])->create();
        MovieList::factory()->count(4)->sequence(fn ($s) => ['title' => 'Nolan marathon '.$s->index, 'is_public' => true])->create();
        DiscussionRoom::factory()->count(4)->sequence(fn ($s) => ['name' => "Nolan's best twist? ".$s->index, 'is_public' => true])->create();

        $response = $this->suggest('nol', $owner)->assertOk()
            ->assertJsonStructure(['movies', 'people', 'members', 'lists', 'rooms', 'unavailable'])
            ->assertJsonPath('unavailable', false);

        foreach (['movies', 'people', 'members', 'lists', 'rooms'] as $group) {
            $this->assertCount(3, $response->json($group), $group);
        }

        $this->assertSame(['title', 'subtitle', 'url', 'image'], array_keys($response->json('movies.0')));
        $this->assertSame('/movies/1001', $response->json('movies.0.url'));
        $this->assertSame('/people/2001', $response->json('people.0.url'));
        $this->assertSame('2010', $response->json('movies.0.subtitle'));
        $this->assertSame('Directing', $response->json('people.0.subtitle'));
    }

    public function test_people_are_searched_with_a_new_tmdb_call(): void
    {
        $this->fakeTmdb();

        $this->suggest('nol')->assertOk();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/search/person')
            && str_contains($request->url(), 'query=nol') && str_contains($request->url(), 'include_adult=false'));
    }

    public function test_fr1_the_query_must_have_two_to_sixty_characters(): void
    {
        $this->fakeTmdb();

        $this->suggest('n')->assertStatus(422)->assertJsonValidationErrors('q');
        $this->suggest(str_repeat('a', 61))->assertStatus(422);
        $this->suggest('   ')->assertStatus(422);
        $this->suggest(str_repeat('a', 60))->assertOk();
        $this->suggest('  no  ')->assertOk();
    }

    public function test_ac2_private_lists_and_private_rooms_of_others_never_appear(): void
    {
        $this->fakeTmdb();
        $viewer = User::factory()->create(['name' => 'Viewer']);
        $other = User::factory()->create(['name' => 'Viewer']);
        MovieList::factory()->for($other)->create(['title' => 'Nolan secret', 'is_public' => false]);
        MovieList::factory()->for($viewer)->create(['title' => 'Nolan mine private', 'is_public' => false]);
        MovieList::factory()->for($other)->create(['title' => 'Nolan open', 'is_public' => true]);
        DiscussionRoom::factory()->create(['name' => 'Nolan hidden room', 'is_public' => false]);
        $joined = DiscussionRoom::factory()->create(['name' => 'Nolan my room', 'is_public' => false]);
        $joined->members()->attach($viewer->id);

        $json = $this->suggest('nolan', $viewer)->assertOk();

        $this->assertSame(['Nolan open'], array_column($json->json('lists'), 'title'));
        $this->assertSame(['Nolan my room'], array_column($json->json('rooms'), 'title'));
    }

    public function test_ac3_blocked_members_and_their_lists_are_left_out(): void
    {
        $this->fakeTmdb();
        $blocked = User::factory()->create(['name' => 'Nolan Blocked', 'is_blocked' => true]);
        User::factory()->create(['name' => 'Nolan Fine']);
        MovieList::factory()->for($blocked)->create(['title' => 'Nolan from blocked', 'is_public' => true]);

        $json = $this->suggest('nolan')->assertOk();

        $this->assertSame(['Nolan Fine'], array_column($json->json('members'), 'title'));
        $this->assertSame([], $json->json('lists'));
    }

    public function test_fr4_a_private_profile_shows_the_name_only(): void
    {
        $this->fakeTmdb();
        User::factory()->create(['name' => 'Nola Private', 'is_profile_public' => false, 'avatar_path' => 'avatars/x.jpg', 'bio' => 'secret bio']);
        User::factory()->create(['name' => 'Nola Open', 'is_profile_public' => true, 'avatar_path' => 'avatars/y.jpg']);

        $members = collect($this->suggest('nola')->assertOk()->json('members'))->keyBy('title');

        $this->assertNull($members['Nola Private']['image']);
        $this->assertNull($members['Nola Private']['subtitle']);
        $this->assertStringContainsString('avatars/y.jpg', $members['Nola Open']['image']);
        $this->assertStringNotContainsString('secret bio', json_encode($members));
    }

    public function test_the_search_is_not_case_sensitive(): void
    {
        $this->fakeTmdb();
        User::factory()->create(['name' => 'Nola Haddad']);

        $this->assertSame(['Nola Haddad'], array_column($this->suggest('NOLA')->json('members'), 'title'));
    }

    public function test_ac4_percent_and_underscore_are_searched_literally(): void
    {
        $this->fakeTmdb();
        $owner = User::factory()->create(['name' => 'Viewer']);
        MovieList::factory()->for($owner)->create(['title' => 'Big 50%_off sale', 'is_public' => true]);
        MovieList::factory()->for($owner)->create(['title' => '50xxoff', 'is_public' => true]);
        MovieList::factory()->for($owner)->create(['title' => 'Other list', 'is_public' => true]);

        $this->assertSame(['Big 50%_off sale'], array_column($this->suggest('50%_off', $owner)->json('lists'), 'title'));
        $this->assertSame([], $this->suggest('%%', $owner)->json('lists'));
        $this->assertSame(['Big 50%_off sale'], array_column($this->suggest('50%', $owner)->json('lists'), 'title'));
    }

    public function test_ac5_when_tmdb_is_down_the_local_groups_still_come_back(): void
    {
        Http::fake(['api.themoviedb.org/3/*' => Http::response([], 500)]);
        User::factory()->create(['name' => 'Nola Haddad']);

        $json = $this->suggest('nol')->assertOk();

        $this->assertTrue($json->json('unavailable'));
        $this->assertSame([], $json->json('movies'));
        $this->assertSame([], $json->json('people'));
        $this->assertSame(['Nola Haddad'], array_column($json->json('members'), 'title'));

        $this->actingAs(User::factory()->create(['name' => 'Viewer']))->get('/search?q=nol')
            ->assertOk()->assertSee('Movies are unavailable right now.')->assertSee('<mark>Nol</mark>a Haddad', false);
    }

    public function test_the_results_page_shows_the_groups_with_see_all_links_and_highlights(): void
    {
        $this->fakeTmdb();
        User::factory()->create(['name' => 'Nola Haddad']);

        $this->actingAs(User::factory()->create(['name' => 'Viewer']))->get('/search?q=nol')
            ->assertOk()
            ->assertSee('<mark>Nol</mark>a Haddad', false)
            ->assertSee('<mark>Nol</mark>an Movie 1', false)
            ->assertSee('See all')
            ->assertSee('type=members', false);
    }

    public function test_the_results_page_pages_local_results_by_twenty(): void
    {
        User::factory()->count(25)->sequence(fn ($s) => ['name' => sprintf('Zed Member %02d', $s->index)])->create();
        $viewer = User::factory()->create(['name' => 'Viewer']);

        $first = $this->actingAs($viewer)->get('/search?q=zed&type=members')->assertOk()
            ->assertSee('25 results')->assertSee('<mark>Zed</mark> Member 19', false)->assertDontSee('Member 20');
        $first->assertSee('page=2', false);

        $this->actingAs($viewer)->get('/search?q=zed&type=members&page=2')->assertOk()
            ->assertSee('<mark>Zed</mark> Member 20', false)->assertSee('<mark>Zed</mark> Member 24', false)->assertDontSee('Member 19');
    }

    public function test_the_movies_tab_uses_tmdb_pages(): void
    {
        $this->fakeTmdb();

        $this->actingAs(User::factory()->create(['name' => 'Viewer']))->get('/search?q=nol&type=movies&page=2')
            ->assertOk()->assertSee('<mark>Nol</mark>an Movie 1', false);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/search/movie') && str_contains($request->url(), 'page=2'));
    }

    public function test_the_results_page_checks_its_input(): void
    {
        $viewer = User::factory()->create(['name' => 'Viewer']);

        $this->actingAs($viewer)->get('/search?q=nol&type=cats')->assertSessionHasErrors('type');
        $this->actingAs($viewer)->get('/search?q=nol&type=members&page=0')->assertSessionHasErrors('page');
        $this->actingAs($viewer)->get('/search?q='.str_repeat('a', 61))->assertSessionHasErrors('q');
        $this->actingAs($viewer)->get('/search?q=n')->assertOk()->assertSee('Type at least 2 characters');
        $this->actingAs($viewer)->get('/search')->assertOk()->assertSee('Type at least 2 characters');
    }

    public function test_an_empty_search_says_so(): void
    {
        $this->fakeTmdb(0, 0);

        $this->actingAs(User::factory()->create(['name' => 'Viewer']))->get('/search?q=zzzz')
            ->assertOk()->assertSee('No results for zzzz');
    }

    public function test_br2_names_are_escaped_on_the_results_page_and_in_highlights(): void
    {
        $this->fakeTmdb(0, 0);
        User::factory()->create(['name' => '<script>alert(1)</script> Nolan']);

        $this->actingAs(User::factory()->create(['name' => 'Viewer']))->get('/search?q=nolan&type=members')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; <mark>Nolan</mark>', false);

        $this->assertSame('a &amp; <mark>b</mark>', (string) SearchHighlight::mark('a & b', 'B'));
        $this->assertSame('x <mark>50%_off</mark>', (string) SearchHighlight::mark('x 50%_off', '50%_off'));
        $this->assertSame('plain', (string) SearchHighlight::mark('plain', ''));
    }

    public function test_the_suggest_route_allows_sixty_requests_a_minute(): void
    {
        $this->fakeTmdb(0, 0);
        $viewer = User::factory()->create(['name' => 'Viewer']);

        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($viewer)->getJson('/search/suggest?q=nol')->assertOk();
        }

        $this->actingAs($viewer)->getJson('/search/suggest?q=nol')->assertStatus(429);
    }

    public function test_the_top_bar_has_the_search_box_with_combobox_markup(): void
    {
        $this->fakeTmdb();

        $this->actingAs(User::factory()->create(['name' => 'Viewer']))->get('/watchlist')
            ->assertOk()
            ->assertSee('data-global-search', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('aria-activedescendant', false)
            ->assertSee('role="listbox"', false)
            ->assertSee('js/global-search.js', false)
            ->assertSee('href="'.route('search.index').'"', false);
    }

    public function test_rooms_show_their_movie_as_the_subtitle(): void
    {
        $this->fakeTmdb(0, 0);
        $movie = Movie::factory()->create(['title' => 'Inception']);
        DiscussionRoom::factory()->create(['name' => 'Dream talk', 'movie_id' => $movie->id, 'is_public' => true]);

        $this->assertSame('Inception', $this->suggest('dream')->json('rooms.0.subtitle'));
    }
}
