<?php

namespace Tests\Feature\Api;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

/** S4-06 FR-3, FR-4, BR-3: movies, lists and the feed. */
class ApiMovieListFeedTest extends ApiTestCase
{
    public function test_search_returns_movie_resources_and_tmdb_paging(): void
    {
        $this->fakeTmdb();
        Sanctum::actingAs(User::factory()->create(), ['read']);

        $this->getJson('/api/v1/movies?query=inter&page=1')
            ->assertOk()
            ->assertJsonPath('data.0.tmdbId', 27205)
            ->assertJsonPath('data.0.posterUrl', 'https://image.tmdb.org/t/p/w342/i.jpg')
            ->assertJsonPath('data.1.releaseDate', null)
            ->assertJsonPath('data.1.posterUrl', null)
            ->assertJsonPath('meta', ['page' => 1, 'totalPages' => 3, 'totalResults' => 41]);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'search/movie') && $request['query'] === 'inter');
    }

    public function test_search_needs_a_query(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read']);

        $this->getJson('/api/v1/movies')->assertUnprocessable()->assertJsonValidationErrors(['query']);
        $this->getJson('/api/v1/movies?query=x&page=501')->assertUnprocessable()->assertJsonValidationErrors(['page']);
    }

    public function test_search_while_tmdb_is_down_is_503(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));
        Sanctum::actingAs(User::factory()->create(), ['read']);

        $this->getJson('/api/v1/movies?query=dune')
            ->assertStatus(503)
            ->assertExactJson(['message' => 'Movies are temporarily unavailable. Please try again later.']);
    }

    public function test_details_include_genres_and_our_members_ratings(): void
    {
        $this->fakeTmdb();
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        Review::factory()->create(['movie_id' => $movie->id, 'rating' => 5]);
        Review::factory()->create(['movie_id' => $movie->id, 'rating' => 4]);
        Review::factory()->create(['movie_id' => $movie->id, 'rating' => 1, 'is_hidden' => true]);
        Sanctum::actingAs(User::factory()->create(), ['read']);

        $this->getJson('/api/v1/movies/27205')
            ->assertOk()
            ->assertJsonPath('data.title', 'Inception')
            ->assertJsonPath('data.runtime', 148)
            ->assertJsonPath('data.genres', ['Action'])
            ->assertJsonPath('data.voteAverage', 8.4)
            ->assertJsonPath('meta.membersRatingsCount', 2)
            ->assertJsonPath('meta.membersAverageRating', 4.5);
    }

    public function test_unknown_movie_details_are_404(): void
    {
        $this->fakeTmdb();
        Sanctum::actingAs(User::factory()->create(), ['read']);

        $this->getJson('/api/v1/movies/999999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'This movie could not be found.']);
    }

    public function test_my_lists_are_mine_only_with_movie_counts(): void
    {
        $user = User::factory()->create();
        $list = MovieList::factory()->create(['user_id' => $user->id, 'title' => 'Sunday classics', 'is_public' => false]);
        $list->movies()->attach(Movie::factory()->count(2)->create());
        MovieList::factory()->create(['title' => 'Not mine']);
        Sanctum::actingAs($user, ['read']);

        $this->getJson('/api/v1/me/lists')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Sunday classics')
            ->assertJsonPath('data.0.isPublic', false)
            ->assertJsonPath('data.0.moviesCount', 2);
    }

    public function test_br3_the_feed_follows_the_privacy_rules_of_the_feed_page(): void
    {
        $viewer = User::factory()->create();
        $friend = User::factory()->create(['name' => 'Friend', 'is_profile_public' => true, 'show_activity' => true]);
        $private = User::factory()->create(['is_profile_public' => false]);
        $viewer->following()->attach([$friend->id, $private->id]);

        Review::factory()->create(['user_id' => $friend->id, 'body' => 'Friend review']);
        Review::factory()->create(['user_id' => $friend->id, 'body' => 'Friend hidden review', 'is_hidden' => true]);
        MovieList::factory()->create(['user_id' => $friend->id, 'title' => 'Friend public list', 'is_public' => true]);
        MovieList::factory()->create(['user_id' => $friend->id, 'title' => 'Friend private list', 'is_public' => false]);
        Review::factory()->create(['user_id' => $private->id, 'body' => 'Private member review']);
        Sanctum::actingAs($viewer, ['read']);

        $response = $this->getJson('/api/v1/me/feed')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure(['data' => [['type', 'at']], 'links', 'meta']);

        $content = $response->getContent();
        $this->assertStringContainsString('Friend review', $content);
        $this->assertStringContainsString('Friend public list', $content);
        $this->assertStringNotContainsString('Friend hidden review', $content);
        $this->assertStringNotContainsString('Friend private list', $content);
        $this->assertStringNotContainsString('Private member review', $content);
        $this->assertEqualsCanonicalizing(['review', 'list'], array_column($response->json('data'), 'type'));
    }
}
