<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** S4-18 AC-3: when TMDB is down, its pages still answer 200 with a calm notice. */
class TmdbUnavailableTest extends TestCase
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

    /** @return array<string, array{string}> */
    public static function tmdbPages(): array
    {
        return [
            'movie search' => ['/movies?query=Inception'],
            'movie details' => ['/movies/27205'],
            'upcoming' => ['/movies/upcoming'],
            'person' => ['/people/6193'],
            'for you' => ['/for-you'],
        ];
    }

    #[DataProvider('tmdbPages')]
    public function test_page_shows_the_unavailable_component(string $url): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response(['status_message' => 'down'], 503)]);

        $this->actingAs(User::factory()->create())
            ->get($url)
            ->assertOk()
            ->assertSee('tmdb-unavailable', false)
            ->assertSee('temporarily unavailable');
    }

    public function test_an_unknown_movie_is_still_a_404_without_the_outage_notice(): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response(['status_code' => 34], 404)]);

        $this->actingAs(User::factory()->create())
            ->get('/movies/999999999')
            ->assertNotFound()
            ->assertDontSee('tmdb-unavailable', false);
    }
}
