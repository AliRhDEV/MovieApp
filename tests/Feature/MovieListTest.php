<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovieListTest extends TestCase
{
    use RefreshDatabase;

    private function listFor(User $owner, bool $public, string $title = 'My Favourites'): MovieList
    {
        return MovieList::factory()->for($owner, 'user')->create([
            'title' => $title,
            'is_public' => $public,
        ]);
    }

    // ---------- Guests ----------

    public function test_guests_are_redirected_to_login(): void
    {
        $list = $this->listFor(User::factory()->create(), public: true);

        $this->get(route('lists.index'))->assertRedirect(route('login'));
        $this->get(route('lists.create'))->assertRedirect(route('login'));
        $this->get(route('lists.show', $list))->assertRedirect(route('login'));
        $this->post(route('lists.store'), ['title' => 'X'])->assertRedirect(route('login'));
        $this->assertSame(1, MovieList::count());
    }

    // ---------- Create ----------

    public function test_user_can_create_a_private_list_by_default(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('lists.store'), [
            'title' => '  Best of 2010  ',
            'description' => 'Movies I loved.',
        ]);

        $list = MovieList::first();
        $response->assertRedirect(route('lists.show', $list));
        $this->assertSame($user->id, $list->user_id);
        $this->assertSame('Best of 2010', $list->title);
        $this->assertFalse($list->is_public);
    }

    public function test_user_can_create_a_public_list(): void
    {
        $this->actingAs(User::factory()->create())->post(route('lists.store'), [
            'title' => 'Shared picks',
            'is_public' => '1',
        ]);

        $this->assertTrue(MovieList::first()->is_public);
    }

    public function test_title_is_required_and_limited(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('lists.store'), ['title' => ''])
            ->assertSessionHasErrors('title');
        $this->actingAs($user)->post(route('lists.store'), ['title' => str_repeat('a', 101)])
            ->assertSessionHasErrors('title');

        $this->assertSame(0, MovieList::count());
    }

    public function test_submitted_user_id_cannot_create_a_list_for_someone_else(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($me)->post(route('lists.store'), [
            'title' => 'Sneaky',
            'user_id' => $other->id,
        ]);

        $this->assertSame($me->id, MovieList::first()->user_id);
    }

    // ---------- View ----------

    public function test_my_lists_page_shows_only_my_lists(): void
    {
        $me = User::factory()->create();
        $this->listFor($me, public: false, title: 'Mine Private');
        $this->listFor(User::factory()->create(), public: true, title: 'Someone Else Public');

        $this->actingAs($me)->get(route('lists.index'))
            ->assertOk()
            ->assertSee('Mine Private')
            ->assertDontSee('Someone Else Public');
    }

    public function test_owner_can_view_their_private_list(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner, public: false);

        $this->actingAs($owner)->get(route('lists.show', $list))
            ->assertOk()
            ->assertSee('My Favourites')
            ->assertSee('Private');
    }

    public function test_another_user_can_view_a_public_list_without_edit_buttons(): void
    {
        $list = $this->listFor(User::factory()->create(), public: true);

        $this->actingAs(User::factory()->create())->get(route('lists.show', $list))
            ->assertOk()
            ->assertSee('My Favourites')
            ->assertDontSee(route('lists.edit', $list), false);
    }

    public function test_another_user_gets_403_on_a_private_list(): void
    {
        $list = $this->listFor(User::factory()->create(), public: false);

        $this->actingAs(User::factory()->create())
            ->get(route('lists.show', $list))
            ->assertForbidden();
    }

    public function test_list_shows_its_movies(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner, public: true);
        $list->movies()->attach(Movie::factory()->create(['title' => 'Inception', 'tmdb_id' => 27205]));

        $this->actingAs($owner)->get(route('lists.show', $list))
            ->assertOk()
            ->assertSee('Inception')
            ->assertSee(route('movies.show', ['id' => 27205]), false);
    }

    // ---------- Edit ----------

    public function test_owner_can_edit_and_update_their_list(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner, public: false);

        $this->actingAs($owner)->get(route('lists.edit', $list))->assertOk();

        $this->actingAs($owner)->put(route('lists.update', $list), [
            'title' => 'Renamed',
            'description' => 'New text',
            'is_public' => '1',
        ])->assertRedirect(route('lists.show', $list));

        $list->refresh();
        $this->assertSame('Renamed', $list->title);
        $this->assertSame('New text', $list->description);
        $this->assertTrue($list->is_public);
    }

    public function test_unticking_public_makes_the_list_private_again(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner, public: true);

        $this->actingAs($owner)->put(route('lists.update', $list), ['title' => 'Still mine']);

        $this->assertFalse($list->refresh()->is_public);
    }

    public function test_another_user_gets_403_on_edit_and_update(): void
    {
        $list = $this->listFor(User::factory()->create(), public: true, title: 'Original');
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('lists.edit', $list))->assertForbidden();
        $this->actingAs($intruder)->put(route('lists.update', $list), ['title' => 'Hacked'])->assertForbidden();

        $this->assertSame('Original', $list->refresh()->title);
    }

    // ---------- Delete ----------

    public function test_owner_can_delete_their_list_and_its_items(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner, public: false);
        $movie = Movie::factory()->create();
        $list->movies()->attach($movie);

        $this->actingAs($owner)->delete(route('lists.destroy', $list))
            ->assertRedirect(route('lists.index'));

        $this->assertModelMissing($list);
        $this->assertDatabaseMissing('movie_list_items', ['movie_list_id' => $list->id]);
        // The movie itself stays in the database for other lists and reviews.
        $this->assertModelExists($movie);
    }

    public function test_another_user_gets_403_on_delete(): void
    {
        $list = $this->listFor(User::factory()->create(), public: true);

        $this->actingAs(User::factory()->create())
            ->delete(route('lists.destroy', $list))
            ->assertForbidden();

        $this->assertModelExists($list);
    }

    public function test_unknown_list_returns_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('lists.show', 999999))
            ->assertNotFound();
    }

    public function test_list_text_is_escaped(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner, public: true, title: '<script>alert(1)</script>');

        $this->actingAs($owner)->get(route('lists.show', $list))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
