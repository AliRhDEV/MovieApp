<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CreateReviewTest extends TestCase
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
    }

    private function fakeMovie(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205,
                'title' => 'Inception',
                'runtime' => 148,
                'vote_average' => 8.4,
                'genres' => [['id' => 28, 'name' => 'Action']],
                'credits' => ['cast' => [], 'crew' => []],
            ]),
        ]);
    }

    public function test_first_review_saves_the_movie_and_duplicate_review_is_refused(): void
    {
        $this->fakeMovie();
        $author = User::factory()->create();
        $someoneElse = User::factory()->create();

        $this->actingAs($author)
            ->post(route('reviews.store', 27205), [
                'rating' => 5,
                'body' => 'I enjoyed this film.',
                'user_id' => $someoneElse->id,
                'is_hidden' => true,
            ])
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHas('status', 'Your review was added.');

        $movie = Movie::where('tmdb_id', 27205)->firstOrFail();
        $this->assertDatabaseHas('reviews', [
            'movie_id' => $movie->id,
            'user_id' => $author->id,
            'rating' => 5,
            'body' => 'I enjoyed this film.',
            'is_hidden' => false,
        ]);

        $this->post(route('reviews.store', 27205), ['rating' => 2, 'body' => 'Changed'])
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHasErrors('review');

        $this->assertSame(1, Movie::where('tmdb_id', 27205)->count());
        $this->assertSame(1, Review::where('movie_id', $movie->id)->count());
        $this->assertSame(5, $author->reviews()->first()->rating);
        Http::assertSentCount(1);
    }

    public function test_rating_is_required_and_between_one_and_five_before_saving_a_movie(): void
    {
        Http::fake();
        $this->actingAs(User::factory()->create());

        foreach ([[], ['rating' => 0], ['rating' => 6], ['rating' => 2.5]] as $invalid) {
            $this->post(route('reviews.store', 27205), $invalid)
                ->assertSessionHasErrors('rating');
        }

        $this->post(route('reviews.store', 27205), ['rating' => 4, 'body' => str_repeat('x', 5001)])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('movies', 0);
        $this->assertDatabaseCount('reviews', 0);
        Http::assertNothingSent();
    }

    public function test_details_page_shows_review_form_and_then_existing_review_message(): void
    {
        $this->fakeMovie();
        $author = User::factory()->create();

        $this->actingAs($author)
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Write a review')
            ->assertSee(route('reviews.store', 27205), false);

        $this->post(route('reviews.store', 27205), ['rating' => 4])
            ->assertSessionHas('status');

        $this->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('You have already reviewed this movie.')
            ->assertDontSee('<form class="review-form"', false);
    }

    public function test_guests_cannot_review_and_missing_movies_are_not_saved(): void
    {
        $this->post(route('reviews.store', 27205), ['rating' => 5])
            ->assertRedirect(route('login'));

        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response(['status_code' => 34], 404),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('reviews.store', 27205), ['rating' => 5])
            ->assertNotFound();

        $this->assertDatabaseCount('movies', 0);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_temporary_tmdb_failure_does_not_create_a_review(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([], 503),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('reviews.store', 27205), ['rating' => 4])
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHasErrors('movie');

        $this->assertDatabaseCount('movies', 0);
        $this->assertDatabaseCount('reviews', 0);
    }
}
