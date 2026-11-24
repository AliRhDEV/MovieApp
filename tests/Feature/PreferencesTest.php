<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('preferences.edit'))->assertRedirect(route('login'));
    }

    public function test_banner_shows_on_movies_until_skipped(): void
    {
        $user = User::factory()->create(['preferences_completed_at' => null]);

        $this->actingAs($user)
            ->get(route('movies.index'))
            ->assertOk()
            ->assertSee('Tell us what you like');

        $this->actingAs($user)
            ->from(route('movies.index'))
            ->post(route('preferences.skip'))
            ->assertRedirect(route('movies.index'));

        $user->refresh();
        $this->assertNotNull($user->preferences_completed_at);

        $this->actingAs($user)
            ->get(route('movies.index'))
            ->assertOk()
            ->assertDontSee('Tell us what you like');
    }

    public function test_preferences_page_shows_all_genres_with_mine_ticked(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        $this->actingAs($user)
            ->get(route('preferences.edit'))
            ->assertOk()
            ->assertSee('Science Fiction')
            ->assertSee('Drama');
    }

    public function test_member_saves_favourite_genres(): void
    {
        $user = User::factory()->create(['preferences_completed_at' => null]);

        $this->actingAs($user)
            ->put(route('preferences.update'), ['genres' => [878, 18]])
            ->assertRedirect(route('preferences.edit'))
            ->assertSessionHas('status', 'Your preferences were saved.');

        $this->assertSame(2, $user->favoriteGenres()->count());
        $this->assertDatabaseHas('genres', ['tmdb_id' => 878, 'name' => 'Science Fiction']);
        $this->assertDatabaseHas('genres', ['tmdb_id' => 18, 'name' => 'Drama']);

        $user->refresh();
        $this->assertNotNull($user->preferences_completed_at);

        $this->actingAs($user)
            ->get(route('preferences.edit'))
            ->assertOk();
    }

    public function test_saving_genres_replaces_the_previous_selection(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        $this->actingAs($user)->put(route('preferences.update'), ['genres' => [18]]);

        $this->assertSame(1, $user->favoriteGenres()->count());
        $this->assertDatabaseHas('user_genre_preferences', ['user_id' => $user->id, 'genre_id' => Genre::where('tmdb_id', 18)->value('id')]);
    }

    public function test_an_invalid_genre_id_is_rejected_and_changes_nothing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('preferences.update'), ['genres' => [99999]])
            ->assertSessionHasErrors('genres.0');

        $this->assertSame(0, $user->favoriteGenres()->count());
    }

    public function test_more_than_eight_genres_is_rejected(): void
    {
        $user = User::factory()->create();
        $tooMany = array_slice(array_keys(config('movies.genres')), 0, 9);

        $this->actingAs($user)
            ->put(route('preferences.update'), ['genres' => $tooMany])
            ->assertSessionHasErrors('genres');

        $this->assertSame(0, $user->favoriteGenres()->count());
    }

    public function test_preferences_are_private_and_not_shown_on_the_public_profile(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $owner->favoriteGenres()->attach($scifi);

        $this->actingAs($viewer)
            ->get(route('users.show', $owner))
            ->assertOk()
            ->assertDontSee('Science Fiction');
    }

    public function test_favourite_people_can_be_removed_from_the_preferences_page(): void
    {
        $user = User::factory()->create();
        $person = Person::factory()->create(['name' => 'Christopher Nolan']);
        $user->favoritePeople()->attach($person);

        $this->actingAs($user)
            ->get(route('preferences.edit'))
            ->assertOk()
            ->assertSee('Christopher Nolan');

        $this->actingAs($user)
            ->delete(route('preferences.people.destroy', ['tmdbId' => $person->tmdb_id]))
            ->assertSessionHas('favorite_status', 'Christopher Nolan removed from your favourites.');

        $this->assertSame(0, $user->favoritePeople()->count());
    }
}
