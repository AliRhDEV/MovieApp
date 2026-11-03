<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UpcomingMoviesTest extends TestCase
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

    private function movie(int $id, string $title, string $releaseDate): array
    {
        return ['id' => $id, 'title' => $title, 'release_date' => $releaseDate, 'overview' => 'Soon.', 'poster_path' => null];
    }

    private function fakeUpcoming(array $results, int $page = 1, int $totalPages = 1): void
    {
        Http::fake([
            'api.themoviedb.org/3/discover/movie*' => Http::response([
                'page' => $page,
                'results' => $results,
                'total_pages' => $totalPages,
                'total_results' => count($results),
            ], 200),
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('movies.upcoming'))->assertRedirect(route('login'));
    }

    public function test_only_movies_with_a_future_release_date_are_shown(): void
    {
        $this->fakeUpcoming([
            $this->movie(1, 'Already Out', now()->subDays(3)->toDateString()),
            $this->movie(2, 'Out Today', now()->toDateString()),
            $this->movie(3, 'Next Month Movie', now()->addMonth()->toDateString()),
            $this->movie(4, 'No Date Movie', ''),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.upcoming'))
            ->assertOk()
            ->assertSee('Next Month Movie')
            ->assertDontSee('Already Out')
            ->assertDontSee('Out Today')
            ->assertDontSee('No Date Movie');
    }

    public function test_tmdb_is_asked_for_future_movies_most_popular_first(): void
    {
        $this->fakeUpcoming([$this->movie(1, 'Soon Movie', now()->addDays(5)->toDateString())]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.upcoming'))
            ->assertOk()
            ->assertSee('Soon Movie')
            ->assertSee('in 5 days');

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), '/discover/movie')
            && str_contains($request->url(), 'primary_release_date.gte=' . now()->addDay()->toDateString())
            && str_contains($request->url(), 'sort_by=popularity.desc')
        );
    }

    public function test_pages_are_requested_from_tmdb_and_linked(): void
    {
        $this->fakeUpcoming([$this->movie(1, 'Future Movie', now()->addWeek()->toDateString())], page: 2, totalPages: 6);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.upcoming', ['page' => 2]))
            ->assertOk()
            ->assertSee('Page 2 of 6')
            ->assertSee(route('movies.upcoming', ['page' => 1]), false)
            ->assertSee(route('movies.upcoming', ['page' => 3]), false);

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), '/discover/movie') && str_contains($request->url(), 'page=2')
        );
    }

    public function test_no_future_movies_shows_a_friendly_message(): void
    {
        $this->fakeUpcoming([$this->movie(1, 'Old Movie', now()->subYear()->toDateString())]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.upcoming'))
            ->assertOk()
            ->assertSee('No upcoming movies found');
    }

    public function test_tmdb_failure_shows_an_error_instead_of_crashing(): void
    {
        Http::fake(['api.themoviedb.org/3/*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.upcoming'))
            ->assertOk()
            ->assertSee('Upcoming movies are temporarily unavailable');
    }

    public function test_invalid_page_is_rejected_without_calling_tmdb(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->get(route('movies.upcoming', ['page' => 0]))
            ->assertSessionHasErrors('page');

        Http::assertNothingSent();
    }

    public function test_navigation_links_to_the_upcoming_page(): void
    {
        $this->fakeUpcoming([]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.upcoming'))
            ->assertSee(route('movies.upcoming'), false)
            ->assertSee('Upcoming');
    }
}
