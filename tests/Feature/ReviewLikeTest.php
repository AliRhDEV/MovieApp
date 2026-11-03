<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReviewLikeTest extends TestCase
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
                'credits' => ['cast' => [], 'crew' => []],
            ]),
        ]);
    }

    private function reviewBy(User $author, Movie $movie, string $body): Review
    {
        return $author->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => 4,
            'body' => $body,
        ]);
    }

    public function test_like_and_unlike_update_counter_without_duplicates_or_removing_other_users_likes(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $review = $this->reviewBy(User::factory()->create(), $movie, 'Good movie');
        $viewer = User::factory()->create();
        $other = User::factory()->create();
        $other->reviewLikes()->create(['review_id' => $review->id]);

        $this->actingAs($viewer)
            ->post(route('reviews.like', $review), ['sort' => 'helpful'])
            ->assertRedirect(route('movies.show', ['id' => 27205, 'sort' => 'helpful']));
        $this->post(route('reviews.like', $review))->assertRedirect();
        $this->assertSame(2, $review->likes()->count());

        $this->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('2 helpful')
            ->assertSee(route('reviews.unlike', $review), false)
            ->assertSee('Unlike');

        $this->delete(route('reviews.unlike', $review))->assertRedirect();
        $this->delete(route('reviews.unlike', $review))->assertRedirect();
        $this->assertSame(1, $review->likes()->count());
        $this->assertDatabaseHas('review_likes', ['user_id' => $other->id, 'review_id' => $review->id]);

        $this->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('1 helpful')
            ->assertSee(route('reviews.like', $review), false)
            ->assertSee('Mark helpful');
    }

    public function test_guests_owners_and_hidden_reviews_cannot_be_liked(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $ownReview = $this->reviewBy($author, $movie, 'Own review');
        $hidden = $this->reviewBy(User::factory()->create(), $movie, 'Hidden review');
        $hidden->is_hidden = true;
        $hidden->save();

        $this->post(route('reviews.like', $ownReview))->assertRedirect(route('login'));
        $this->delete(route('reviews.unlike', $ownReview))->assertRedirect(route('login'));

        $this->actingAs($author)
            ->post(route('reviews.like', $ownReview))->assertForbidden();
        $this->delete(route('reviews.unlike', $ownReview))->assertForbidden();
        $this->post(route('reviews.like', $hidden))->assertNotFound();
        $this->delete(route('reviews.unlike', $hidden))->assertNotFound();
        $this->post(route('reviews.like', ['review' => 99999]))->assertNotFound();
        $this->assertDatabaseCount('review_likes', 0);

        $this->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('0 helpful')
            ->assertDontSee(route('reviews.like', $ownReview), false)
            ->assertDontSee('Hidden review');
    }

    public function test_helpful_sort_ranks_liked_reviews_first_and_newest_sort_remains_default(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $popular = $this->reviewBy(User::factory()->create(), $movie, 'Popular review');
        $popular->created_at = now()->subDays(2);
        $popular->save();
        $recent = $this->reviewBy(User::factory()->create(), $movie, 'Recent review');
        $viewer = User::factory()->create();
        $viewer->reviewLikes()->create(['review_id' => $popular->id]);
        User::factory()->create()->reviewLikes()->create(['review_id' => $popular->id]);

        $this->actingAs($viewer)
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSeeInOrder(['Recent review', 'Popular review'])
            ->assertSee('Average user rating: 4.0/5 (2 ratings)');

        $this->get(route('movies.show', ['id' => 27205, 'sort' => 'helpful']))
            ->assertOk()
            ->assertSeeInOrder(['Popular review', 'Recent review'])
            ->assertSee('2 helpful')
            ->assertSee('0 helpful')
            ->assertSee(route('reviews.unlike', $popular), false)
            ->assertSee(route('reviews.like', $recent), false);
    }

    public function test_helpful_sort_is_preserved_by_review_pagination(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        for ($i = 1; $i <= 11; $i++) {
            $this->reviewBy(User::factory()->create(), $movie, "Review number {$i}");
        }

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', ['id' => 27205, 'sort' => 'helpful']))
            ->assertOk()
            ->assertSee('Page 1 of 2')
            ->assertSee('sort=helpful', false);

        $this->get(route('movies.show', ['id' => 27205, 'sort' => 'helpful', 'page' => 2]))
            ->assertOk()
            ->assertSee('Page 2 of 2')
            ->assertSee('Review number 1<', false);
    }
}
