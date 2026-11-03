<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EditReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.token' => 'test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205,
                'title' => 'Inception',
                'runtime' => 148,
                'credits' => ['cast' => [], 'crew' => []],
            ]),
        ]);
    }

    private function reviewBy(User $author, Movie $movie, int $rating = 4, bool $hidden = false): Review
    {
        $review = $author->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => $rating,
            'body' => 'Original review',
        ]);
        $review->is_hidden = $hidden;
        $review->save();

        return $review;
    }

    public function test_author_can_edit_and_delete_a_review(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
        $author = User::factory()->create();
        $review = $this->reviewBy($author, $movie);

        $this->actingAs($author)
            ->get(route('reviews.edit', $review))
            ->assertOk()
            ->assertSee('Original review');

        $this->put(route('reviews.update', $review), ['rating' => 5, 'body' => 'Revised review'])
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHas('status', 'Your review was updated.');
        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'rating' => 5, 'body' => 'Revised review']);

        $this->put(route('reviews.update', $review), ['rating' => 3, 'body' => ''])
            ->assertRedirect(route('movies.show', 27205));
        $this->assertNull($review->fresh()->body);

        $this->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHas('status', 'Your review was deleted.');
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_another_user_cannot_edit_update_or_delete_the_review(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $review = $this->reviewBy($author, $movie);

        $this->actingAs(User::factory()->create())
            ->get(route('reviews.edit', $review))
            ->assertForbidden();
        $this->put(route('reviews.update', $review), ['rating' => 1, 'body' => 'Changed'])
            ->assertForbidden();
        $this->delete(route('reviews.destroy', $review))
            ->assertForbidden();

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'rating' => 4, 'body' => 'Original review']);
    }

    public function test_guests_cannot_change_reviews_and_unknown_reviews_return_404(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $review = $this->reviewBy(User::factory()->create(), $movie);

        $this->get(route('reviews.edit', $review))->assertRedirect(route('login'));
        $this->put(route('reviews.update', $review), ['rating' => 2])->assertRedirect(route('login'));
        $this->delete(route('reviews.destroy', $review))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('reviews.edit', ['review' => 99999]))
            ->assertNotFound();
    }

    public function test_invalid_update_leaves_the_review_unchanged(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $review = $this->reviewBy($author, $movie);

        $this->actingAs($author)
            ->put(route('reviews.update', $review), ['rating' => 6, 'body' => str_repeat('x', 5001)])
            ->assertSessionHasErrors(['rating', 'body']);

        $this->assertSame(4, $review->fresh()->rating);
        $this->assertSame('Original review', $review->fresh()->body);
    }

    public function test_only_the_author_sees_edit_and_delete_actions(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $review = $this->reviewBy($author, $movie);

        $this->actingAs($author)
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee(route('reviews.edit', $review), false)
            ->assertSee('action="'.route('reviews.destroy', $review).'"', false);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertDontSee(route('reviews.edit', $review), false)
            ->assertDontSee('action="'.route('reviews.destroy', $review).'"', false);
    }

    public function test_average_user_rating_changes_after_edit_and_delete_and_ignores_hidden_reviews(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $review = $this->reviewBy($author, $movie, 4);
        $this->reviewBy(User::factory()->create(), $movie, 2);
        $this->reviewBy(User::factory()->create(), $movie, 1, true);

        $this->actingAs($author)
            ->get(route('movies.show', 27205))
            ->assertSee('Average user rating: 3.0/5 (2 ratings)');

        $this->put(route('reviews.update', $review), ['rating' => 5, 'body' => 'Updated']);
        $this->get(route('movies.show', 27205))
            ->assertSee('Average user rating: 3.5/5 (2 ratings)');

        $this->delete(route('reviews.destroy', $review));
        $this->get(route('movies.show', 27205))
            ->assertSee('Average user rating: 2.0/5 (1 rating)');
    }
}
