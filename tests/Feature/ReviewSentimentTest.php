<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReviewSentimentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.tmdb.token' => 'test-token']);
        Http::preventStrayRequests();
        Http::fake(['api.themoviedb.org/3/movie/27205*' => Http::response([
            'id' => 27205, 'title' => 'Inception', 'credits' => ['cast' => [], 'crew' => []],
        ])]);
    }

    private function review(Movie $movie, string $body, int $rating = 4): Review
    {
        return User::factory()->create()->reviews()->create([
            'movie_id' => $movie->id, 'rating' => $rating, 'body' => $body,
        ]);
    }

    public function test_derived_sentiment_changes_on_edit_and_cannot_be_supplied_by_a_user(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $this->actingAs($author)->post(route('reviews.store', 27205), [
            'rating' => 5, 'body' => 'A wonderful movie', 'sentiment' => 'negative',
        ])->assertRedirect();
        $review = $author->reviews()->where('movie_id', $movie->id)->firstOrFail();
        $this->assertSame('positive', $review->sentiment);

        $this->put(route('reviews.update', $review), [
            'rating' => 1, 'body' => 'Terrible, a waste of time', 'sentiment' => 'positive',
        ])->assertRedirect();
        $this->assertSame('negative', $review->fresh()->sentiment);
    }

    public function test_fill_command_updates_missing_sentiment_and_force_recalculates(): void
    {
        $movie = Movie::factory()->create();
        $review = $this->review($movie, 'Brilliant and beautiful', 5);
        DB::table('reviews')->where('id', $review->id)->update(['sentiment' => null]);
        $this->artisan('reviews:sentiment')->expectsOutput('positive: 1')->assertExitCode(0);
        $this->assertSame('positive', $review->fresh()->sentiment);
        $this->artisan('reviews:sentiment')->expectsOutput('positive: 0')->assertExitCode(0);
        $this->artisan('reviews:sentiment --force')->expectsOutput('positive: 1')->assertExitCode(0);
    }

    public function test_filter_combines_with_helpful_sort_and_summary_ignores_hidden_reviews(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        foreach (range(1, 12) as $number) {
            $this->review($movie, "Amazing brilliant movie {$number}", 5);
        }
        $negative = $this->review($movie, 'Terrible, a boring waste', 1);
        $hidden = $this->review($movie, 'Awful and boring', 1);
        $hidden->is_hidden = true;
        $hidden->save();
        $viewer = User::factory()->create();

        $this->actingAs($viewer)->get(route('movies.show', ['id' => 27205, 'sentiment' => 'negative', 'sort' => 'helpful']))
            ->assertOk()->assertSee($negative->body)
            ->assertDontSee($hidden->body)
            ->assertSee('Positive: 92% (12)')
            ->assertSee('Negative: 8% (1)')
            ->assertSee('🙁 Negative');

        $this->get(route('movies.show', ['id' => 27205, 'sentiment' => 'positive', 'sort' => 'helpful']))
            ->assertOk()->assertSee('Page 1 of 2')
            ->assertSee('sentiment=positive', false)->assertSee('sort=helpful', false);
        $this->get(route('movies.show', ['id' => 27205, 'sentiment' => 'angry']))
            ->assertSessionHasErrors('sentiment');
    }

    public function test_review_totals_and_pages_are_right_when_some_reviews_have_no_sentiment_yet(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        foreach (range(1, 12) as $number) {
            $this->review($movie, "Amazing brilliant movie {$number}", 5);
        }
        $this->review($movie, 'Terrible, a boring waste', 1);
        // Two older reviews that reviews:sentiment has not filled in yet.
        foreach (range(1, 2) as $number) {
            $old = $this->review($movie, "Seen it {$number}", 2);
            DB::table('reviews')->where('id', $old->id)->update(['sentiment' => null]);
        }

        // All 15 visible reviews count for the rating and the pager, with or without a sentiment.
        $all = $this->actingAs(User::factory()->create())->get(route('movies.show', 27205))->assertOk();
        $this->assertSame(15, $all->viewData('ratingCount'));
        $this->assertEqualsWithDelta((12 * 5 + 1 + 2 * 2) / 15, $all->viewData('averageRating'), 0.0001);
        $this->assertSame(15, $all->viewData('reviews')->total());
        $this->assertSame(13, $all->viewData('sentimentTotal'));

        // The filter pages over the 12 positive ones only: 10 on the first page, 2 on the second.
        $secondPage = $this->get(route('movies.show', ['id' => 27205, 'sentiment' => 'positive', 'page' => 2]))->assertOk();
        $this->assertSame(12, $secondPage->viewData('reviews')->total());
        $this->assertCount(2, $secondPage->viewData('reviews')->items());

        // A sentiment nobody has: an empty list, not an error.
        $neutral = $this->get(route('movies.show', ['id' => 27205, 'sentiment' => 'neutral']))->assertOk();
        $this->assertSame(0, $neutral->viewData('reviews')->total());
    }
}
