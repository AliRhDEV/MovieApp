<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Where to watch: stream/rent/buy providers by region (S3-37). */
class WhereToWatchTest extends TestCase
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

    private function fakeMovie(int $id, string $title, array $overrides = []): void
    {
        Http::fake([
            "api.themoviedb.org/3/movie/{$id}*" => Http::response(array_merge([
                'id' => $id,
                'title' => $title,
                'credits' => ['cast' => [], 'crew' => []],
            ], $overrides), 200),
        ]);
    }

    public function test_stream_rent_and_buy_rows_show_providers_with_logos_for_lebanon(): void
    {
        $this->fakeMovie(27205, 'Inception', [
            'watch/providers' => ['results' => [
                'LB' => [
                    'link' => 'https://www.themoviedb.org/movie/27205-inception/watch?locale=LB',
                    'flatrate' => [['provider_name' => 'Netflix', 'logo_path' => '/netflix.jpg', 'display_priority' => 0]],
                    'rent' => [['provider_name' => 'Apple TV', 'logo_path' => '/appletv.jpg', 'display_priority' => 0]],
                    'buy' => [['provider_name' => 'Google Play Movies', 'logo_path' => '/gplay.jpg', 'display_priority' => 0]],
                ],
            ]],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('movies.show', 27205));

        $response->assertOk()
            ->assertSee('Stream')
            ->assertSee('Rent')
            ->assertSee('Buy')
            ->assertSee('Netflix')
            ->assertSee('Apple TV')
            ->assertSee('Google Play Movies')
            ->assertSee('https://image.tmdb.org/t/p/w92/netflix.jpg', false);
    }

    public function test_switching_region_is_remembered_for_the_next_movie_page(): void
    {
        $this->fakeMovie(27205, 'Inception', [
            'watch/providers' => ['results' => [
                'FR' => [
                    'link' => 'https://www.themoviedb.org/movie/27205-inception/watch?locale=FR',
                    'flatrate' => [['provider_name' => 'Netflix FR', 'logo_path' => '/netflix.jpg', 'display_priority' => 0]],
                ],
            ]],
        ]);

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('movies.show', ['id' => 27205, 'region' => 'FR']))
            ->assertOk()
            ->assertSee('Netflix FR');

        $this->fakeMovie(157336, 'Interstellar', [
            'watch/providers' => ['results' => [
                'LB' => [
                    'link' => 'https://www.themoviedb.org/movie/157336-interstellar/watch?locale=LB',
                    'flatrate' => [['provider_name' => 'OSN LB only', 'logo_path' => '/osn.jpg', 'display_priority' => 0]],
                ],
                'FR' => [
                    'link' => 'https://www.themoviedb.org/movie/157336-interstellar/watch?locale=FR',
                    'flatrate' => [['provider_name' => 'Netflix FR again', 'logo_path' => '/netflix.jpg', 'display_priority' => 0]],
                ],
            ]],
        ]);

        // No ?region= this time: the FR choice from the previous request should still apply (FR-3).
        $this->actingAs($user)
            ->get(route('movies.show', 157336))
            ->assertOk()
            ->assertSee('Netflix FR again')
            ->assertDontSee('OSN LB only');
    }

    public function test_empty_region_shows_the_not_available_message(): void
    {
        $this->fakeMovie(27205, 'Inception', [
            'watch/providers' => ['results' => [
                'FR' => [
                    'link' => 'https://www.themoviedb.org/movie/27205-inception/watch?locale=FR',
                    'flatrate' => [['provider_name' => 'Netflix', 'logo_path' => '/netflix.jpg', 'display_priority' => 0]],
                ],
            ]],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Not available to stream in Lebanon yet.');
    }

    public function test_an_invalid_region_is_rejected(): void
    {
        $this->fakeMovie(27205, 'Inception');

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', ['id' => 27205, 'region' => 'ZZ']))
            ->assertSessionHasErrors('region');
    }

    public function test_justwatch_attribution_is_shown_whenever_providers_are_rendered(): void
    {
        $this->fakeMovie(27205, 'Inception', [
            'watch/providers' => ['results' => [
                'LB' => [
                    'link' => 'https://www.themoviedb.org/movie/27205-inception/watch?locale=LB',
                    'flatrate' => [['provider_name' => 'Netflix', 'logo_path' => '/netflix.jpg', 'display_priority' => 0]],
                ],
            ]],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Streaming data by')
            ->assertSee('JustWatch');
    }

    public function test_the_page_still_makes_only_one_tmdb_request(): void
    {
        $this->fakeMovie(27205, 'Inception', [
            'watch/providers' => ['results' => [
                'LB' => [
                    'link' => 'https://www.themoviedb.org/movie/27205-inception/watch?locale=LB',
                    'flatrate' => [['provider_name' => 'Netflix', 'logo_path' => '/netflix.jpg', 'display_priority' => 0]],
                ],
            ]],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk();

        Http::assertSentCount(1);
    }
}
