<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MovieReviewsTest extends TestCase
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

    private function reviewBy(User $author, Movie $movie, string $body, int $rating = 4): Review
    {
        return $author->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => $rating,
            'body' => $body,
        ]);
    }

    public function test_visible_reviews_show_newest_first_with_author_date_rating_and_escaped_body(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $olderAuthor = User::factory()->create(['name' => 'Older Author']);
        $newerAuthor = User::factory()->create(['name' => 'Newer Author']);
        $older = $this->reviewBy($olderAuthor, $movie, 'Earlier review', 2);
        $older->created_at = now()->subDays(2);
        $older->save();
        $this->reviewBy($newerAuthor, $movie, '<script>alert(1)</script> Latest review', 5);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Average user rating: 3.5/5 (2 ratings)')
            ->assertSeeInOrder(['Newer Author', 'Earlier review'])
            ->assertSee('Older Author')
            ->assertSee(route('users.show', $olderAuthor), false)
            ->assertSee($older->created_at->format('M j, Y'))
            ->assertSee('2/5')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Latest review', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_hidden_and_other_movie_reviews_are_excluded_from_list_and_average(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $otherMovie = Movie::factory()->create();
        $this->reviewBy(User::factory()->create(), $movie, 'Visible review', 4);
        $hidden = $this->reviewBy(User::factory()->create(), $movie, 'Hidden review', 1);
        $hidden->is_hidden = true;
        $hidden->save();
        $this->reviewBy(User::factory()->create(), $otherMovie, 'Different movie review', 5);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Average user rating: 4.0/5 (1 rating)')
            ->assertSee('Visible review')
            ->assertDontSee('Hidden review')
            ->assertDontSee('Different movie review');
    }

    public function test_review_list_can_page_through_all_visible_reviews(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        for ($i = 1; $i <= 11; $i++) {
            $this->reviewBy(User::factory()->create(), $movie, "Review number {$i}");
        }

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Average user rating: 4.0/5 (11 ratings)')
            ->assertSee('Review number 11')
            ->assertDontSee('Review number 1<', false)
            ->assertSee('Page 1 of 2');

        $this->get(route('movies.show', ['id' => 27205, 'page' => 2]))
            ->assertOk()
            ->assertSee('Review number 1<', false)
            ->assertDontSee('Review number 11')
            ->assertSee('Page 2 of 2');
    }
}
