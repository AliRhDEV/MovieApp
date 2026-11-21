<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SpoilerWarningTest extends TestCase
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

    public function test_author_can_mark_and_unmark_a_review_and_sentiment_uses_the_full_body(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();

        $this->actingAs($author)->post(route('reviews.store', 27205), [
            'rating' => 5,
            'body' => 'A brilliant and beautiful ending',
            'has_spoilers' => '1',
        ])->assertRedirect(route('movies.show', 27205));

        $review = $author->reviews()->where('movie_id', $movie->id)->firstOrFail();
        $this->assertTrue($review->has_spoilers);
        $this->assertSame('positive', $review->sentiment);

        $this->get(route('reviews.edit', $review))
            ->assertOk()->assertSee('Contains spoilers')->assertSee('checked', false);

        $this->put(route('reviews.update', $review), [
            'rating' => 1,
            'body' => 'Terrible, a boring waste of time',
            'has_spoilers' => '0',
        ])->assertRedirect(route('movies.show', 27205));

        $this->assertFalse($review->fresh()->has_spoilers);
        $this->assertSame('negative', $review->fresh()->sentiment);
    }

    public function test_readers_get_collapsed_escaped_body_on_movie_profile_and_feed(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $viewer = User::factory()->create();
        $viewer->following()->attach($author->id);
        $body = '<script>alert(1)</script> The ending reveals everything.';
        $author->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => 4,
            'body' => $body,
            'has_spoilers' => true,
        ]);

        foreach ([
            route('movies.show', 27205),
            route('users.show', ['user' => $author->id]),
            route('feed.index'),
        ] as $url) {
            $this->actingAs($viewer)->get($url)
                ->assertOk()
                ->assertSee('<details class="spoiler-review">', false)
                ->assertSee('aria-label="Contains spoilers"', false)
                ->assertSee('This review contains spoilers')
                ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
                ->assertDontSee('<script>alert(1)</script>', false);
        }
    }

    public function test_author_and_admin_see_the_text_directly_with_badge(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $admin = User::factory()->for(Role::firstOrCreate(['name' => 'admin']), 'role')->create();
        $author->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => 5,
            'body' => 'The final shot tells the whole story.',
            'has_spoilers' => true,
        ]);

        foreach ([$author, $admin] as $viewer) {
            $this->actingAs($viewer)->get(route('movies.show', 27205))
                ->assertOk()
                ->assertSee('⚠ Spoilers')
                ->assertSee('The final shot tells the whole story.')
                ->assertDontSee('<details class="spoiler-review">', false);
        }
    }

    public function test_old_reviews_default_to_no_spoilers_and_invalid_values_are_rejected(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $author = User::factory()->create();
        $review = $author->reviews()->create([
            'movie_id' => $movie->id, 'rating' => 3, 'body' => 'No surprise here.',
        ]);

        $this->assertFalse($review->fresh()->has_spoilers);
        $this->actingAs(User::factory()->create())->get(route('movies.show', 27205))
            ->assertOk()->assertSee('No surprise here.')
            ->assertDontSee('<details class="spoiler-review">', false);

        $this->actingAs($author)->put(route('reviews.update', $review), [
            'rating' => 3, 'body' => 'No surprise here.', 'has_spoilers' => 'invalid',
        ])->assertSessionHasErrors('has_spoilers');
        $this->assertFalse($review->fresh()->has_spoilers);
    }
}
