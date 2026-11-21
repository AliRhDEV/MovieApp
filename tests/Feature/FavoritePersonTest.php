<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FavoritePersonTest extends TestCase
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

    private function fakeNolan(): void
    {
        Http::fake([
            'api.themoviedb.org/3/person/525*' => Http::response([
                'id' => 525,
                'name' => 'Christopher Nolan',
                'profile_path' => '/nolan.jpg',
                'known_for_department' => 'Directing',
                'movie_credits' => ['cast' => [], 'crew' => []],
            ]),
        ]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->post(route('preferences.people.store', ['tmdbId' => 525]))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('people', 0);
    }

    public function test_member_favourites_a_person_from_their_page(): void
    {
        $this->fakeNolan();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('people.show', 525))
            ->post(route('preferences.people.store', ['tmdbId' => 525]))
            ->assertRedirect(route('people.show', 525))
            ->assertSessionHas('favorite_status', 'Christopher Nolan added to your favourites.');

        $this->assertDatabaseHas('people', ['tmdb_id' => 525, 'name' => 'Christopher Nolan']);
        $this->assertSame(1, $user->favoritePeople()->count());

        $this->actingAs($user)
            ->get(route('people.show', 525))
            ->assertOk()
            ->assertSee('In your favourites');
    }

    public function test_favouriting_the_same_person_twice_keeps_one_row_and_calls_tmdb_once(): void
    {
        $this->fakeNolan();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('preferences.people.store', ['tmdbId' => 525]));
        $this->actingAs($user)
            ->post(route('preferences.people.store', ['tmdbId' => 525]))
            ->assertSessionHas('favorite_status', 'Christopher Nolan is already in your favourites.');

        $this->assertSame(1, $user->favoritePeople()->count());
        $this->assertDatabaseCount('people', 1);
        Http::assertSentCount(1);
    }

    public function test_a_21st_favourite_person_is_refused(): void
    {
        $user = User::factory()->create();
        $user->favoritePeople()->attach(Person::factory()->count(20)->create());

        $this->fakeNolan();

        $this->actingAs($user)
            ->post(route('preferences.people.store', ['tmdbId' => 525]))
            ->assertSessionHas('favorite_error', 'You can only have 20 favourite people. Remove one before adding another.');

        $this->assertSame(20, $user->favoritePeople()->count());
    }

    public function test_unknown_tmdb_person_returns_404(): void
    {
        Http::fake(['api.themoviedb.org/3/person/*' => Http::response(['status_message' => 'Not found'], 404)]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('preferences.people.store', ['tmdbId' => 999999999]))
            ->assertNotFound();

        $this->assertDatabaseCount('people', 0);
    }

    public function test_tmdb_outage_shows_a_friendly_flash_error(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('TMDB is down')]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('preferences.people.store', ['tmdbId' => 525]))
            ->assertSessionHas('favorite_error', 'This person could not be added right now. Please try again later.');

        $this->assertDatabaseCount('people', 0);
    }

    public function test_member_removes_a_person_and_the_person_row_is_kept(): void
    {
        $user = User::factory()->create();
        $person = Person::factory()->create(['tmdb_id' => 525, 'name' => 'Christopher Nolan']);
        $user->favoritePeople()->attach($person);

        $this->actingAs($user)
            ->from(route('people.show', 525))
            ->delete(route('preferences.people.destroy', ['tmdbId' => 525]))
            ->assertRedirect(route('people.show', 525))
            ->assertSessionHas('favorite_status', 'Christopher Nolan removed from your favourites.');

        $this->assertSame(0, $user->favoritePeople()->count());
        $this->assertDatabaseHas('people', ['id' => $person->id]);
    }

    public function test_removing_a_person_not_in_favourites_is_harmless(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('movies.index'))
            ->delete(route('preferences.people.destroy', ['tmdbId' => 525]))
            ->assertRedirect(route('movies.index'))
            ->assertSessionHas('favorite_status', 'This person was not in your favourites.');
    }

    public function test_favourite_button_toggles_on_the_person_page(): void
    {
        $this->fakeNolan();

        $this->actingAs(User::factory()->create())
            ->get(route('people.show', 525))
            ->assertOk()
            ->assertSee('Favourite')
            ->assertDontSee('In your favourites');
    }
}
