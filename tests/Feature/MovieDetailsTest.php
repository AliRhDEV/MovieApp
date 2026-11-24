<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MovieDetailsTest extends TestCase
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

    private function fakeMovie(array $overrides = []): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response(array_merge([
                'id' => 27205,
                'title' => 'Inception',
                'overview' => 'A thief enters dreams to steal secrets.',
                'release_date' => '2010-07-15',
                'runtime' => 148,
                'poster_path' => '/inception.jpg',
                'vote_average' => 8.4,
                'original_language' => 'en',
                'genres' => [['id' => 28, 'name' => 'Action']],
                'credits' => [
                    'cast' => [
                        ['name' => 'Leonardo DiCaprio', 'character' => 'Cobb', 'profile_path' => '/leo.jpg'],
                        ['name' => 'Elliot Page', 'character' => 'Ariadne', 'profile_path' => null],
                    ],
                    'crew' => [
                        ['name' => 'Hans Zimmer', 'job' => 'Original Music Composer'],
                        ['name' => 'Christopher Nolan', 'job' => 'Director'],
                    ],
                ],
            ], $overrides), 200),
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('movies.show', 27205))->assertRedirect(route('login'));
    }

    public function test_details_page_shows_director_runtime_and_cast(): void
    {
        $this->fakeMovie();

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Inception')
            ->assertSee('Christopher Nolan')
            ->assertDontSee('Hans Zimmer')
            ->assertSee('2h 28m')
            ->assertSee('Leonardo DiCaprio')
            ->assertSee('Cobb')
            ->assertSee('https://image.tmdb.org/t/p/w185/leo.jpg', false);
    }

    public function test_missing_information_shows_not_available(): void
    {
        $this->fakeMovie([
            'runtime' => null,
            'overview' => '',
            'credits' => ['cast' => [], 'crew' => []],
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk();

        $this->assertGreaterThanOrEqual(
            3,
            substr_count($response->getContent(), 'Not available'),
            'Director, runtime and cast should each show "Not available".'
        );
    }

    public function test_page_has_empty_reviews_watchlist_button_and_add_to_list_menu(): void
    {
        $this->fakeMovie();

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('No reviews yet.')
            ->assertSee('data-feature="watchlist"', false)
            ->assertDontSee('data-placeholder="watchlist"', false)
            ->assertSee('data-feature="add-to-list"', false);
    }

    public function test_unknown_movie_returns_404(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/999999999*' => Http::response(['status_code' => 34], 404),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 999999999))
            ->assertNotFound()
            ->assertSee('This movie could not be found.');
    }

    public function test_cast_is_limited_to_ten_people(): void
    {
        $cast = [];
        for ($i = 1; $i <= 15; $i++) {
            $cast[] = ['name' => "Actor {$i}", 'character' => "Role {$i}", 'profile_path' => null];
        }

        $this->fakeMovie(['credits' => ['cast' => $cast, 'crew' => []]]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Actor 10')
            ->assertDontSee('Actor 11');
    }
}
