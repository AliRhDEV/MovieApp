<?php

namespace Tests\Feature;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Models\Genre;
use App\Models\Movie;
use App\Services\LocalMovieService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocalMovieServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tests never use a real token or call the real TMDB API.
        config([
            'services.tmdb.token' => 'test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);
    }

    private function fakeInception(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205,
                'title' => 'Inception',
                'overview' => 'A thief enters dreams to steal secrets.',
                'release_date' => '2010-07-15',
                'runtime' => 148,
                'poster_path' => '/inception-poster.jpg',
                'backdrop_path' => '/inception-backdrop.jpg',
                'original_language' => 'en',
                'vote_average' => 8.4,
                'vote_count' => 35000,
                'popularity' => 85.123,
                'genres' => [
                    ['id' => 28, 'name' => 'Action'],
                    ['id' => 878, 'name' => 'Science Fiction'],
                ],
            ], 200),
        ]);
    }

    public function test_first_call_saves_the_movie_from_tmdb(): void
    {
        $this->fakeInception();

        $movie = app(LocalMovieService::class)->findOrCreate(27205);

        $this->assertDatabaseHas('movies', [
            'tmdb_id' => 27205,
            'title' => 'Inception',
            'runtime' => 148,
            'original_language' => 'en',
        ]);
        $this->assertSame('Inception', $movie->title);
    }

    public function test_calling_twice_with_the_same_id_creates_one_row(): void
    {
        $this->fakeInception();
        $service = app(LocalMovieService::class);

        $first = $service->findOrCreate(27205);
        $second = $service->findOrCreate(27205);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Movie::where('tmdb_id', 27205)->count());
        // TMDB is only called the first time.
        Http::assertSentCount(1);
    }

    public function test_genres_are_saved_with_the_movie(): void
    {
        $this->fakeInception();

        $movie = app(LocalMovieService::class)->findOrCreate(27205);

        $this->assertSame(2, $movie->genres()->count());
        $this->assertTrue(Genre::where('tmdb_id', 28)->where('name', 'Action')->exists());
    }

    public function test_an_already_saved_movie_is_returned_without_calling_tmdb(): void
    {
        Http::fake();
        $saved = Movie::create(['tmdb_id' => 155, 'title' => 'The Dark Knight']);

        $movie = app(LocalMovieService::class)->findOrCreate(155);

        $this->assertSame($saved->id, $movie->id);
        Http::assertNothingSent();
    }

    public function test_an_invalid_tmdb_id_throws_a_clear_error_and_saves_nothing(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/999999999*' => Http::response([
                'success' => false,
                'status_code' => 34,
                'status_message' => 'The resource you requested could not be found.',
            ], 404),
        ]);

        try {
            app(LocalMovieService::class)->findOrCreate(999999999);
            $this->fail('Expected TmdbMovieNotFoundException was not thrown.');
        } catch (TmdbMovieNotFoundException $e) {
            $this->assertStringContainsString('999999999', $e->getMessage());
        }

        $this->assertSame(0, Movie::count());
    }

    public function test_zero_or_negative_ids_are_rejected_without_calling_tmdb(): void
    {
        Http::fake();

        foreach ([0, -5] as $badId) {
            try {
                app(LocalMovieService::class)->findOrCreate($badId);
                $this->fail("Expected an error for id {$badId}.");
            } catch (TmdbMovieNotFoundException $e) {
                // expected
            }
        }

        Http::assertNothingSent();
        $this->assertSame(0, Movie::count());
    }
}
