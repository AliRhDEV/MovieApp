<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ForYouTest extends TestCase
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

    private function movie(array $overrides = []): array
    {
        return array_merge([
            'vote_count' => 1000,
            'adult' => false,
            'release_date' => '2020-01-01',
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('for-you.index'))->assertRedirect(route('login'));
    }

    public function test_nav_bar_has_a_for_you_link(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('movies.index'))
            ->assertOk()
            ->assertSee(route('for-you.index'), false);
    }

    public function test_demo_data_suggests_movies_from_all_three_sources_with_reasons_in_order(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $drama = Genre::firstOrCreate(['tmdb_id' => 18], ['name' => 'Drama']);
        $user->favoriteGenres()->attach([$scifi->id, $drama->id]);

        $nolan = Person::factory()->create(['tmdb_id' => 525, 'name' => 'Christopher Nolan']);
        $user->favoritePeople()->attach($nolan);

        $inception = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
        $user->reviews()->create(['movie_id' => $inception->id, 'rating' => 5, 'body' => 'A masterpiece.']);

        $arrival = $this->movie(['id' => 329865, 'title' => 'Arrival', 'genre_ids' => [878], 'vote_average' => 7.0, 'popularity' => 20]);
        $tenet = $this->movie(['id' => 577922, 'title' => 'Tenet', 'genre_ids' => [53], 'vote_average' => 9.5, 'popularity' => 100]);
        $interstellar = $this->movie(['id' => 157336, 'title' => 'Interstellar', 'genre_ids' => [878], 'vote_average' => 8.6, 'popularity' => 70]);
        // Still returned by TMDB, but must be excluded: the member already reviewed it.
        $inceptionCandidate = $this->movie(['id' => 27205, 'title' => 'Inception', 'genre_ids' => [878], 'vote_average' => 9.9, 'popularity' => 99]);

        Http::fake([
            'api.themoviedb.org/3/discover/movie*with_genres=878*' => Http::response(['results' => [$arrival, $interstellar, $inceptionCandidate]]),
            'api.themoviedb.org/3/discover/movie*with_genres=18*' => Http::response(['results' => []]),
            'api.themoviedb.org/3/discover/movie*with_people=525*' => Http::response(['results' => [$interstellar, $tenet]]),
            'api.themoviedb.org/3/movie/27205/recommendations*' => Http::response(['results' => [$interstellar]]),
        ]);

        $html = $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSeeInOrder(['Interstellar', 'Tenet', 'Arrival'])
            ->assertSee('Because you loved Inception')
            ->assertSee('With Christopher Nolan')
            ->assertSee('Because you like Science Fiction')
            ->getContent();

        // Inception itself is excluded; the one mention left is the "loved" reason text.
        $this->assertSame(1, substr_count($html, 'Inception'));
    }

    public function test_a_watched_movie_is_excluded(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        $tenet = Movie::factory()->create(['tmdb_id' => 577922, 'title' => 'Tenet']);
        $user->watchHistory()->create(['movie_id' => $tenet->id, 'watched_at' => now()]);

        Http::fake([
            'api.themoviedb.org/3/discover/movie*with_genres=878*' => Http::response(['results' => [
                $this->movie(['id' => 577922, 'title' => 'Tenet', 'genre_ids' => [878], 'vote_average' => 9.0, 'popularity' => 90]),
                $this->movie(['id' => 329865, 'title' => 'Arrival', 'genre_ids' => [878], 'vote_average' => 7.0, 'popularity' => 20]),
            ]]),
        ]);

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertDontSee('Tenet')
            ->assertSee('Arrival');
    }

    public function test_new_member_with_no_data_sees_popular_movies_with_a_hint(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'api.themoviedb.org/3/discover/movie*' => Http::response(['results' => [
                $this->movie(['id' => 1, 'title' => 'Popular One', 'genre_ids' => [878], 'vote_average' => 8.0, 'popularity' => 90]),
            ]]),
        ]);

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Popular One')
            ->assertSee('Choose your favourite genres to get better suggestions')
            ->assertSee(route('preferences.edit'), false);
    }

    public function test_results_are_cached_and_rebuilt_after_a_preference_change(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        Http::fake([
            'api.themoviedb.org/3/discover/movie*' => Http::response(['results' => [
                $this->movie(['id' => 1, 'title' => 'One', 'genre_ids' => [878], 'vote_average' => 7.0, 'popularity' => 50]),
            ]]),
        ]);

        $this->actingAs($user)->get(route('for-you.index'))->assertOk();
        Http::assertSentCount(1);

        // Second visit within 30 minutes is served from the cache (AC-7).
        $this->actingAs($user)->get(route('for-you.index'))->assertOk();
        Http::assertSentCount(1);

        // Saving new preferences clears the cache (AC-4).
        $this->actingAs($user)->put(route('preferences.update'), ['genres' => [878, 18]]);

        $this->actingAs($user)->get(route('for-you.index'))->assertOk();
        Http::assertSentCount(3);
    }

    public function test_partial_tmdb_failure_still_shows_the_working_sources(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        $inception = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
        $user->reviews()->create(['movie_id' => $inception->id, 'rating' => 5, 'body' => 'Loved it.']);

        Http::fake([
            'api.themoviedb.org/3/discover/movie*with_genres=878*' => Http::response([], 500),
            'api.themoviedb.org/3/movie/27205/recommendations*' => Http::response(['results' => [
                $this->movie(['id' => 157336, 'title' => 'Interstellar', 'genre_ids' => [878], 'vote_average' => 8.6, 'popularity' => 70]),
            ]]),
        ]);

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Interstellar')
            ->assertSee('Because you loved Inception');
    }

    public function test_a_total_tmdb_outage_shows_a_friendly_message(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        Http::fake(['*' => Http::response([], 500)]);

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Suggestions are temporarily unavailable.');
    }

    public function test_results_are_paginated_twenty_per_page(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        $results = collect(range(1, 25))->map(fn (int $i) => $this->movie([
            'id' => 100000 + $i,
            'title' => "Movie {$i}",
            'genre_ids' => [878],
            'vote_average' => 5 + ($i / 25),
            'popularity' => $i,
        ]))->all();

        Http::fake([
            'api.themoviedb.org/3/discover/movie*with_genres=878*' => Http::response(['results' => $results]),
        ]);

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Page 1 of 2');

        $this->actingAs($user)
            ->get(route('for-you.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Page 2 of 2');
    }

    public function test_an_invalid_page_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('for-you.index', ['page' => 3]))
            ->assertSessionHasErrors('page');
    }

    /** Ahmad's PR #69 review: a TMDB outage must not be cached for 30 minutes. */
    public function test_a_tmdb_outage_is_not_cached_so_it_recovers_on_the_next_request(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        // One endpoint, two calls: down the first time, back up the second (a single Http::fake()
        // registration, since a later Http::fake() call can't override an earlier wildcard stub).
        Http::fake([
            'api.themoviedb.org/3/discover/movie*with_genres=878*' => Http::sequence()
                ->push(['message' => 'down'], 500)
                ->push(['results' => [
                    $this->movie(['id' => 1, 'title' => 'Back Online', 'genre_ids' => [878], 'vote_average' => 7.0, 'popularity' => 50]),
                ]]),
        ]);

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Suggestions are temporarily unavailable.');

        // If the outage had been cached for 30 minutes, this would still show the "unavailable" message.
        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Back Online');
    }

    /** Ahmad's PR #69 review: deleting a review must refresh suggestions, not just posting one. */
    public function test_deleting_a_review_clears_the_cached_suggestions(): void
    {
        $user = User::factory()->create();
        $inception = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
        $review = $user->reviews()->create(['movie_id' => $inception->id, 'rating' => 5, 'body' => 'A masterpiece.']);

        Http::fake([
            'api.themoviedb.org/3/movie/27205/recommendations*' => Http::response(['results' => [
                $this->movie(['id' => 157336, 'title' => 'Interstellar', 'genre_ids' => [878], 'vote_average' => 8.6, 'popularity' => 70]),
            ]]),
            'api.themoviedb.org/3/discover/movie*' => Http::response(['results' => [
                $this->movie(['id' => 1, 'title' => 'Popular One', 'genre_ids' => [878], 'vote_average' => 7.0, 'popularity' => 50]),
            ]]),
        ]);

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Interstellar');
        Http::assertSentCount(1);

        // Still well within the 30-minute cache window, but the loved review behind this is gone.
        $review->delete();

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Popular One');
        Http::assertSentCount(2);
    }

    /** Ahmad's PR #69 review: ?page=2 with fewer than 21 results should show page 1, not "No suggestions yet". */
    public function test_requesting_a_page_past_the_last_one_falls_back_to_the_last_page(): void
    {
        $user = User::factory()->create();
        $scifi = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($scifi);

        $results = collect(range(1, 15))->map(fn (int $i) => $this->movie([
            'id' => 200000 + $i,
            'title' => "Movie {$i}",
            'genre_ids' => [878],
            'vote_average' => 6.0,
            'popularity' => $i,
        ]))->all();

        Http::fake([
            'api.themoviedb.org/3/discover/movie*with_genres=878*' => Http::response(['results' => $results]),
        ]);

        $this->actingAs($user)
            ->get(route('for-you.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Movie 1')
            ->assertDontSee('No suggestions yet');
    }

    /** Ahmad's PR #69 review: the "With ..." label should only name the (up to 5) people actually searched. */
    public function test_the_people_label_only_names_the_five_people_actually_searched(): void
    {
        $user = User::factory()->create();

        foreach (['Nolan', 'Spielberg', 'Scorsese', 'Tarantino', 'Villeneuve', 'Fincher'] as $i => $name) {
            $person = Person::factory()->create(['tmdb_id' => 900 + $i, 'name' => $name]);
            $user->favoritePeople()->attach($person);
        }

        Http::fake([
            'api.themoviedb.org/3/discover/movie*with_people=*' => Http::response(['results' => [
                $this->movie(['id' => 1, 'title' => 'Ensemble Picture', 'genre_ids' => [878], 'vote_average' => 7.0, 'popularity' => 50]),
            ]]),
        ]);

        $html = $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('With Nolan, Spielberg, Scorsese, Tarantino, Villeneuve', $html);
        $this->assertStringNotContainsString('Fincher', $html);
    }

    /** Ahmad's PR #69 review: the no-preferences fallback should hide already-watched movies too. */
    public function test_the_no_preferences_fallback_hides_an_already_watched_movie(): void
    {
        $user = User::factory()->create();
        $watched = Movie::factory()->create(['tmdb_id' => 42, 'title' => 'Already Watched']);
        $user->watchHistory()->create(['movie_id' => $watched->id, 'watched_at' => now()]);

        Http::fake([
            'api.themoviedb.org/3/discover/movie*' => Http::response(['results' => [
                $this->movie(['id' => 42, 'title' => 'Already Watched', 'genre_ids' => [878], 'vote_average' => 8.0, 'popularity' => 90]),
                $this->movie(['id' => 1, 'title' => 'Popular One', 'genre_ids' => [878], 'vote_average' => 7.0, 'popularity' => 80]),
            ]]),
        ]);

        $this->actingAs($user)
            ->get(route('for-you.index'))
            ->assertOk()
            ->assertSee('Popular One')
            ->assertDontSee('Already Watched');
    }
}
