<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ListMoviesTest extends TestCase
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

    private function fakeInception(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205,
                'title' => 'Inception',
                'release_date' => '2010-07-15',
                'runtime' => 148,
                'poster_path' => '/inception.jpg',
                'genres' => [['id' => 28, 'name' => 'Action']],
                'credits' => ['cast' => [], 'crew' => []],
            ], 200),
        ]);
    }

    private function listFor(User $owner, string $title = 'Favourites', bool $public = false): MovieList
    {
        return MovieList::factory()->for($owner, 'user')->create(['title' => $title, 'is_public' => $public]);
    }

    private function addFromDetailsPage(User $user, MovieList $list, int $tmdbId = 27205)
    {
        return $this->actingAs($user)
            ->from(route('movies.show', $tmdbId))
            ->post(route('lists.movies.store'), ['list_id' => $list->id, 'tmdb_id' => $tmdbId]);
    }

    // ---------- Adding ----------

    public function test_guests_cannot_add_movies(): void
    {
        $list = $this->listFor(User::factory()->create());

        $this->post(route('lists.movies.store'), ['list_id' => $list->id, 'tmdb_id' => 27205])
            ->assertRedirect(route('login'));
    }

    public function test_owner_adds_a_movie_and_it_is_saved_locally_on_first_add(): void
    {
        $this->fakeInception();
        $owner = User::factory()->create();
        $list = $this->listFor($owner);

        $this->addFromDetailsPage($owner, $list)
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHas('list_status', 'Added "Inception" to "Favourites".');

        $movie = Movie::where('tmdb_id', 27205)->first();
        $this->assertNotNull($movie, 'LocalMovieService should have saved the movie.');
        $this->assertTrue($list->movies()->whereKey($movie->id)->exists());
    }

    public function test_a_movie_appears_only_once_per_list(): void
    {
        $this->fakeInception();
        $owner = User::factory()->create();
        $list = $this->listFor($owner);

        $this->addFromDetailsPage($owner, $list);
        $this->addFromDetailsPage($owner, $list)
            ->assertSessionHas('list_status', '"Inception" is already in "Favourites".');

        $this->assertSame(1, $list->movies()->count());
        $this->assertSame(1, Movie::where('tmdb_id', 27205)->count());
        // TMDB was only called for the first add.
        Http::assertSentCount(1);
    }

    public function test_the_same_movie_can_be_in_two_different_lists(): void
    {
        $this->fakeInception();
        $owner = User::factory()->create();
        $first = $this->listFor($owner, 'First');
        $second = $this->listFor($owner, 'Second');

        $this->addFromDetailsPage($owner, $first);
        $this->addFromDetailsPage($owner, $second);

        $this->assertSame(1, $first->movies()->count());
        $this->assertSame(1, $second->movies()->count());
        $this->assertSame(1, Movie::count());
    }

    public function test_cannot_add_to_another_users_list(): void
    {
        Http::fake();
        $list = $this->listFor(User::factory()->create(), public: true);

        $this->addFromDetailsPage(User::factory()->create(), $list)->assertForbidden();

        $this->assertSame(0, $list->movies()->count());
        Http::assertNothingSent();
    }

    public function test_unknown_tmdb_movie_shows_an_error_and_adds_nothing(): void
    {
        Http::fake(['api.themoviedb.org/3/movie/999999999*' => Http::response(['status_code' => 34], 404)]);
        $owner = User::factory()->create();
        $list = $this->listFor($owner);

        $this->addFromDetailsPage($owner, $list, 999999999)
            ->assertSessionHas('list_error', 'This movie could not be found.');

        $this->assertSame(0, Movie::count());
        $this->assertSame(0, $list->movies()->count());
    }

    public function test_list_and_movie_are_required(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post(route('lists.movies.store'), [])
            ->assertSessionHasErrors(['list_id', 'tmdb_id']);
    }

    public function test_unknown_list_returns_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('lists.movies.store'), ['list_id' => 999999, 'tmdb_id' => 27205])
            ->assertNotFound();
    }

    // ---------- Removing ----------

    public function test_owner_can_remove_a_movie_and_the_movie_stays_saved(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner);
        $movie = Movie::factory()->create(['title' => 'Inception']);
        $list->movies()->attach($movie);

        $this->actingAs($owner)->delete(route('lists.movies.destroy', [$list, $movie]))
            ->assertRedirect(route('lists.show', $list))
            ->assertSessionHas('status', 'Removed "Inception" from the list.');

        $this->assertSame(0, $list->movies()->count());
        $this->assertModelExists($movie);
    }

    public function test_another_user_cannot_remove_a_movie(): void
    {
        $list = $this->listFor(User::factory()->create(), public: true);
        $movie = Movie::factory()->create();
        $list->movies()->attach($movie);

        $this->actingAs(User::factory()->create())
            ->delete(route('lists.movies.destroy', [$list, $movie]))
            ->assertForbidden();

        $this->assertSame(1, $list->movies()->count());
    }

    public function test_remove_button_is_only_shown_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner, public: true);
        $movie = Movie::factory()->create();
        $list->movies()->attach($movie);
        $removeUrl = route('lists.movies.destroy', [$list, $movie]);

        $this->actingAs($owner)->get(route('lists.show', $list))->assertSee($removeUrl, false);
        $this->actingAs(User::factory()->create())->get(route('lists.show', $list))->assertDontSee($removeUrl, false);
    }

    // ---------- Details page menu ----------

    public function test_details_page_menu_lists_only_my_lists_and_marks_ones_that_have_the_movie(): void
    {
        $this->fakeInception();
        $me = User::factory()->create();
        $withMovie = $this->listFor($me, 'Already Has It');
        $this->listFor($me, 'Empty List');
        $this->listFor(User::factory()->create(), 'Not Mine', public: true);
        $withMovie->movies()->attach(Movie::factory()->create(['tmdb_id' => 27205]));

        $this->actingAs($me)->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee(route('lists.movies.store'), false)
            ->assertSee('Already Has It (already added)')
            ->assertSee('Empty List')
            ->assertDontSee('Not Mine');
    }

    public function test_details_page_offers_to_create_a_list_when_i_have_none(): void
    {
        $this->fakeInception();

        $this->actingAs(User::factory()->create())->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Create a list')
            ->assertSee(route('lists.create'), false);
    }
}
