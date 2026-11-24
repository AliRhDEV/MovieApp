<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\MovieNight;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminMovieManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']));
        $admin->save();

        return $admin;
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Corrected Title',
            'overview' => 'A corrected overview.',
            'release_date' => '2020-05-17',
            'runtime' => 123,
            'poster_path' => '/new-poster.jpg',
            'trailer_url' => 'https://example.test/trailer',
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $movie = Movie::factory()->create();

        $this->get(route('admin.movies.index'))->assertRedirect(route('login'));
        $this->get(route('admin.movies.edit', $movie))->assertRedirect(route('login'));
        $this->put(route('admin.movies.update', $movie), $this->validData())->assertRedirect(route('login'));
        $this->delete(route('admin.movies.destroy', $movie), ['confirm_delete' => 1])->assertRedirect(route('login'));
    }

    public function test_regular_members_are_forbidden(): void
    {
        $member = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'Untouched']);

        $this->actingAs($member)->get(route('admin.movies.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.movies.edit', $movie))->assertForbidden();
        $this->actingAs($member)->put(route('admin.movies.update', $movie), $this->validData())->assertForbidden();
        $this->actingAs($member)->delete(route('admin.movies.destroy', $movie), ['confirm_delete' => 1])->assertForbidden();

        $this->assertDatabaseHas('movies', ['id' => $movie->id, 'title' => 'Untouched']);
    }

    public function test_admin_sees_movies_with_usage_counts(): void
    {
        $movie = Movie::factory()->create(['title' => 'Counted Film', 'tmdb_id' => 4242]);
        $member = User::factory()->create();
        $member->reviews()->create(['movie_id' => $movie->id, 'rating' => 5, 'body' => 'Great']);
        $member->watchlistItems()->create(['movie_id' => $movie->id]);

        $this->actingAs($this->createAdmin())
            ->get(route('admin.movies.index'))
            ->assertOk()
            ->assertSee('Counted Film')
            ->assertSee('4242')
            ->assertSee('1 review')
            ->assertSee('1 on watchlists');
    }

    public function test_empty_state_is_friendly(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('admin.movies.index'))
            ->assertOk()
            ->assertSee('No movies found.');
    }

    public function test_search_matches_title_and_tmdb_id(): void
    {
        Movie::factory()->create(['title' => 'Alpha Story', 'tmdb_id' => 1111]);
        Movie::factory()->create(['title' => 'Beta Story', 'tmdb_id' => 2222]);
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.movies.index', ['q' => 'Alpha']))
            ->assertSee('Alpha Story')->assertDontSee('Beta Story');

        $this->actingAs($admin)->get(route('admin.movies.index', ['q' => '2222']))
            ->assertSee('Beta Story')->assertDontSee('Alpha Story');
    }

    public function test_list_is_paginated_and_keeps_the_search(): void
    {
        foreach (range(1, 17) as $number) {
            Movie::factory()->create(['title' => sprintf('Paged Film %02d', $number)]);
        }

        $this->actingAs($this->createAdmin())
            ->get(route('admin.movies.index', ['q' => 'Paged']))
            ->assertOk()
            ->assertSee('Paged Film 01')
            ->assertDontSee('Paged Film 17')
            ->assertSee('q=Paged', false);
    }

    public function test_movie_text_is_escaped(): void
    {
        Movie::factory()->create(['title' => '<script>alert(1)</script>']);

        $this->actingAs($this->createAdmin())
            ->get(route('admin.movies.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_edit_form_shows_current_values_and_read_only_tmdb_id(): void
    {
        $movie = Movie::factory()->create([
            'title' => 'Form Film',
            'tmdb_id' => 31337,
            'runtime' => 101,
        ]);

        $this->actingAs($this->createAdmin())
            ->get(route('admin.movies.edit', $movie))
            ->assertOk()
            ->assertSee('Form Film')
            ->assertSee('31337')
            ->assertSee('readonly', false)
            ->assertSee('value="101"', false);
    }

    public function test_admin_can_update_a_movie_without_calling_tmdb(): void
    {
        Http::fake();
        $movie = Movie::factory()->create(['title' => 'Old Title']);

        $this->actingAs($this->createAdmin())
            ->put(route('admin.movies.update', $movie), $this->validData())
            ->assertRedirect(route('admin.movies.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('movies', [
            'id' => $movie->id,
            'title' => 'Corrected Title',
            'overview' => 'A corrected overview.',
            'runtime' => 123,
            'poster_path' => '/new-poster.jpg',
            'trailer_url' => 'https://example.test/trailer',
        ]);
        $this->assertSame('2020-05-17', $movie->fresh()->release_date->format('Y-m-d'));
        Http::assertNothingSent();
    }

    public function test_optional_fields_can_be_cleared(): void
    {
        $movie = Movie::factory()->create(['runtime' => 100, 'trailer_url' => 'https://example.test/t']);

        $this->actingAs($this->createAdmin())
            ->put(route('admin.movies.update', $movie), $this->validData([
                'overview' => '',
                'release_date' => '',
                'runtime' => '',
                'poster_path' => '',
                'trailer_url' => '',
            ]))
            ->assertRedirect(route('admin.movies.index'));

        $movie->refresh();
        $this->assertNull($movie->overview);
        $this->assertNull($movie->release_date);
        $this->assertNull($movie->runtime);
        $this->assertNull($movie->trailer_url);
    }

    public function test_invalid_data_is_rejected_and_nothing_changes(): void
    {
        $movie = Movie::factory()->create(['title' => 'Keep Me']);
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->put(route('admin.movies.update', $movie), $this->validData(['title' => '']))
            ->assertSessionHasErrors('title');

        $this->actingAs($admin)
            ->put(route('admin.movies.update', $movie), $this->validData(['runtime' => 'abc']))
            ->assertSessionHasErrors('runtime');

        $this->actingAs($admin)
            ->put(route('admin.movies.update', $movie), $this->validData(['runtime' => 0]))
            ->assertSessionHasErrors('runtime');

        $this->actingAs($admin)
            ->put(route('admin.movies.update', $movie), $this->validData(['release_date' => 'not-a-date']))
            ->assertSessionHasErrors('release_date');

        $this->actingAs($admin)
            ->put(route('admin.movies.update', $movie), $this->validData(['trailer_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('trailer_url');

        $this->assertSame('Keep Me', $movie->fresh()->title);
    }

    public function test_tmdb_id_cannot_be_changed(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 555]);

        $this->actingAs($this->createAdmin())
            ->put(route('admin.movies.update', $movie), $this->validData(['tmdb_id' => 999]))
            ->assertRedirect(route('admin.movies.index'));

        $this->assertSame(555, $movie->fresh()->tmdb_id);
    }

    public function test_delete_requires_explicit_confirmation(): void
    {
        $movie = Movie::factory()->create();
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->delete(route('admin.movies.destroy', $movie))
            ->assertSessionHasErrors('confirm_delete');

        $this->assertDatabaseHas('movies', ['id' => $movie->id]);
    }

    public function test_delete_removes_related_records_and_keeps_everything_else(): void
    {
        $movie = Movie::factory()->create(['title' => 'Doomed Film']);
        $other = Movie::factory()->create(['title' => 'Survivor Film']);
        $member = User::factory()->create();

        $member->reviews()->create(['movie_id' => $movie->id, 'rating' => 3, 'body' => 'x']);
        $member->reviews()->create(['movie_id' => $other->id, 'rating' => 4, 'body' => 'y']);
        $member->watchlistItems()->create(['movie_id' => $movie->id]);
        $member->watchHistory()->create(['movie_id' => $movie->id, 'watched_at' => now()]);

        $list = MovieList::factory()->for($member, 'user')->create();
        $list->movies()->attach([$movie->id, $other->id]);

        $night = MovieNight::factory()->for($member, 'host')->create(['selected_movie_id' => $movie->id]);

        $this->actingAs($this->createAdmin())
            ->delete(route('admin.movies.destroy', $movie), ['confirm_delete' => 1])
            ->assertRedirect(route('admin.movies.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('movies', ['id' => $movie->id]);
        $this->assertDatabaseMissing('reviews', ['movie_id' => $movie->id]);
        $this->assertDatabaseMissing('watchlist_items', ['movie_id' => $movie->id]);
        $this->assertDatabaseMissing('watch_history', ['movie_id' => $movie->id]);
        $this->assertDatabaseMissing('movie_list_items', ['movie_id' => $movie->id]);

        $this->assertDatabaseHas('movies', ['id' => $other->id]);
        $this->assertDatabaseHas('reviews', ['movie_id' => $other->id]);
        $this->assertDatabaseHas('movie_list_items', ['movie_id' => $other->id]);
        $this->assertDatabaseHas('movie_lists', ['id' => $list->id]);
        $this->assertDatabaseHas('users', ['id' => $member->id]);

        // The movie night survives and simply loses its selected movie.
        $this->assertNull($night->fresh()->selected_movie_id);
    }

    public function test_unknown_movie_returns_404(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.movies.edit', ['movie' => 99999]))->assertNotFound();
        $this->actingAs($admin)->put(route('admin.movies.update', ['movie' => 99999]), $this->validData())->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.movies.destroy', ['movie' => 99999]), ['confirm_delete' => 1])->assertNotFound();
    }

    public function test_admin_navigation_links_to_the_movies_page(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.movies.index'), false)
            ->assertDontSee('Movies (coming soon)');
    }
}
