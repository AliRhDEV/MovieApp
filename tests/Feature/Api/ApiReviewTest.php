<?php

namespace Tests\Feature\Api;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/** S4-06 FR-3, FR-6, BR-1, BR-3: the review endpoints. */
class ApiReviewTest extends ApiTestCase
{
    public function test_a_review_is_created_with_201_and_the_same_rules_as_the_web(): void
    {
        $this->fakeTmdb();
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['read', 'write']);

        $this->postJson('/api/v1/movies/27205/reviews', ['rating' => 5, 'body' => 'A wonderful, brilliant film.', 'has_spoilers' => false])
            ->assertCreated()
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.movie.tmdbId', 27205)
            ->assertJsonPath('data.isHidden', false);

        $review = $user->reviews()->sole();
        $this->assertSame('Inception', $review->movie->title);
        // The review observer filled the sentiment, exactly as for a review from the movie page.
        $this->assertNotNull($review->sentiment);
    }

    public function test_a_second_review_of_the_same_movie_is_409(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        Review::factory()->create(['user_id' => $user->id, 'movie_id' => $movie->id]);
        Sanctum::actingAs($user, ['read', 'write']);

        $this->postJson('/api/v1/movies/27205/reviews', ['rating' => 3])
            ->assertStatus(409)
            ->assertExactJson(['message' => 'You have already reviewed this movie.']);
    }

    public function test_review_validation_is_json_422(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->postJson('/api/v1/movies/27205/reviews', ['rating' => 9, 'body' => str_repeat('a', 5001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating', 'body']);
    }

    public function test_reviewing_an_unknown_movie_is_404(): void
    {
        $this->fakeTmdb();
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->postJson('/api/v1/movies/999999999/reviews', ['rating' => 3])->assertNotFound();
    }

    public function test_the_author_can_update_and_delete_their_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $user->id, 'rating' => 2]);
        Sanctum::actingAs($user, ['read', 'write']);

        $this->putJson('/api/v1/reviews/'.$review->id, ['rating' => 4, 'body' => 'Better on a second watch.', 'has_spoilers' => true])
            ->assertOk()
            ->assertJsonPath('data.rating', 4)
            ->assertJsonPath('data.hasSpoilers', true);

        $this->deleteJson('/api/v1/reviews/'.$review->id)->assertNoContent();
        $this->assertModelMissing($review);
    }

    public function test_ac6_another_members_review_cannot_be_changed(): void
    {
        $review = Review::factory()->create(['rating' => 2, 'body' => 'Original.']);
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->putJson('/api/v1/reviews/'.$review->id, ['rating' => 5])->assertForbidden()->assertJsonStructure(['message']);
        $this->deleteJson('/api/v1/reviews/'.$review->id)->assertForbidden();

        $this->assertSame('Original.', $review->fresh()->body);
    }

    public function test_a_read_token_cannot_write_reviews(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user, ['read']);

        $this->postJson('/api/v1/movies/27205/reviews', ['rating' => 3])->assertForbidden();
        $this->putJson('/api/v1/reviews/'.$review->id, ['rating' => 3])->assertForbidden();
        $this->deleteJson('/api/v1/reviews/'.$review->id)->assertForbidden();
    }

    public function test_br3_a_movies_reviews_never_include_hidden_ones_or_emails(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create(['name' => 'Sara Haddad', 'email' => 'sara@example.test']);
        Review::factory()->create(['movie_id' => $movie->id, 'user_id' => $author->id, 'body' => 'Visible review']);
        Review::factory()->create(['movie_id' => $movie->id, 'body' => 'Hidden review', 'is_hidden' => true]);
        Sanctum::actingAs(User::factory()->create(), ['read']);

        $response = $this->getJson('/api/v1/movies/27205/reviews')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.body', 'Visible review')
            ->assertJsonPath('data.0.author.name', 'Sara Haddad')
            ->assertJsonMissingPath('data.0.author.email')
            ->assertJsonMissingPath('data.0.isHidden');

        $this->assertStringNotContainsString('sara@example.test', $response->getContent());
        $this->assertStringNotContainsString('Hidden review', $response->getContent());
    }

    public function test_a_movie_nobody_reviewed_has_an_empty_list(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read']);

        $this->getJson('/api/v1/movies/550/reviews')->assertOk()->assertJsonPath('meta.total', 0)->assertJsonPath('data', []);
    }

    public function test_my_reviews_include_my_hidden_ones_flagged(): void
    {
        $user = User::factory()->create();
        Review::factory()->create(['user_id' => $user->id, 'is_hidden' => true]);
        Review::factory()->create(['user_id' => $user->id]);
        Review::factory()->create(); // someone else's
        Sanctum::actingAs($user, ['read']);

        $response = $this->getJson('/api/v1/me/reviews')->assertOk()->assertJsonPath('meta.total', 2);

        $this->assertEqualsCanonicalizing([true, false], array_column($response->json('data'), 'isHidden'));
    }
}
