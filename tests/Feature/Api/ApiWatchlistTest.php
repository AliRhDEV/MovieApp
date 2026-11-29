<?php

namespace Tests\Feature\Api;

use App\Models\Movie;
use App\Models\User;
use App\Models\WatchlistItem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

/** S4-06 FR-3, FR-6: the watchlist endpoints. */
class ApiWatchlistTest extends ApiTestCase
{
    public function test_the_watchlist_is_paginated_newest_first(): void
    {
        $user = User::factory()->create();
        $older = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
        $newer = Movie::factory()->create(['tmdb_id' => 157336, 'title' => 'Interstellar']);
        $user->watchlistItems()->create(['movie_id' => $older->id])->forceFill(['created_at' => now()->subDay()])->save();
        $user->watchlistItems()->create(['movie_id' => $newer->id]);
        WatchlistItem::factory()->create(); // someone else's
        Sanctum::actingAs($user, ['read']);

        $this->getJson('/api/v1/me/watchlist')
            ->assertOk()
            ->assertJsonStructure(['data' => [['tmdbId', 'title', 'addedAt', 'movie' => ['tmdbId', 'title', 'posterUrl']]], 'links', 'meta' => ['current_page', 'total']])
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.tmdbId', 157336)
            ->assertJsonPath('data.1.title', 'Inception');
    }

    public function test_ac3_adding_twice_gives_201_then_409_and_one_row(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['read', 'write']);

        $this->postJson('/api/v1/me/watchlist', ['tmdb_id' => 157336])
            ->assertCreated()
            ->assertJsonPath('data.tmdbId', 157336)
            ->assertJsonPath('data.title', 'Interstellar');

        $this->postJson('/api/v1/me/watchlist', ['tmdb_id' => 157336])
            ->assertStatus(409)
            ->assertExactJson(['message' => '"Interstellar" is already in your watchlist.']);

        $this->assertSame(1, $user->watchlistItems()->count());
    }

    public function test_the_movie_is_added_to_the_same_watchlist_as_the_web_page(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['read', 'write']);

        $this->postJson('/api/v1/me/watchlist', ['tmdb_id' => 157336])->assertCreated();

        $this->actingAs($user, 'web')->get(route('watchlist.index'))->assertOk()->assertSee('Interstellar');
    }

    public function test_validation_errors_are_json_422(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->postJson('/api/v1/me/watchlist', ['tmdb_id' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['tmdb_id']]);
    }

    public function test_an_unknown_movie_gives_404(): void
    {
        $this->fakeTmdb();
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->postJson('/api/v1/me/watchlist', ['tmdb_id' => 999999999])
            ->assertNotFound()
            ->assertExactJson(['message' => 'This movie could not be found.']);
    }

    public function test_tmdb_down_gives_503(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->postJson('/api/v1/me/watchlist', ['tmdb_id' => 27205])
            ->assertStatus(503)
            ->assertJsonStructure(['message']);
    }

    public function test_removing_gives_204_then_404(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $user->watchlistItems()->create(['movie_id' => $movie->id]);
        Sanctum::actingAs($user, ['read', 'write']);

        $this->deleteJson('/api/v1/me/watchlist/27205')->assertNoContent();
        $this->assertSame(0, $user->watchlistItems()->count());
        $this->assertDatabaseHas('movies', ['tmdb_id' => 27205]); // kept for reviews and lists

        $this->deleteJson('/api/v1/me/watchlist/27205')
            ->assertNotFound()
            ->assertExactJson(['message' => 'This movie was not in your watchlist.']);
    }

    public function test_br1_another_members_watchlist_cannot_be_touched(): void
    {
        $owner = User::factory()->create();
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $owner->watchlistItems()->create(['movie_id' => $movie->id]);
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->deleteJson('/api/v1/me/watchlist/27205')->assertNotFound();
        $this->getJson('/api/v1/me/watchlist')->assertOk()->assertJsonPath('meta.total', 0);
        $this->assertSame(1, $owner->watchlistItems()->count());
    }
}
