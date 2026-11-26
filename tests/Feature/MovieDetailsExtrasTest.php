<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Trailer, "More like this" and clickable cast on the movie details page. */
class MovieDetailsExtrasTest extends TestCase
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
                'runtime' => 148,
                'credits' => [
                    'cast' => [['id' => 6193, 'name' => 'Leonardo DiCaprio', 'character' => 'Cobb']],
                    'crew' => [['name' => 'Christopher Nolan', 'job' => 'Director']],
                ],
                'videos' => ['results' => [
                    ['site' => 'YouTube', 'type' => 'Teaser', 'key' => 'teaserKey01', 'official' => true],
                    ['site' => 'Vimeo', 'type' => 'Trailer', 'key' => 'vimeoKey001', 'official' => true],
                    ['site' => 'YouTube', 'type' => 'Trailer', 'key' => 'trailerKey1', 'official' => true],
                ]],
                'recommendations' => ['results' => [
                    ['id' => 157336, 'title' => 'Interstellar', 'vote_average' => 8.4, 'release_date' => '2014-11-05'],
                    ['id' => 155, 'title' => 'The Dark Knight', 'vote_average' => 8.5, 'release_date' => '2008-07-16'],
                ]],
            ], $overrides), 200),
        ]);
    }

    private function details()
    {
        return $this->actingAs(User::factory()->create())->get(route('movies.show', 27205));
    }

    public function test_one_request_asks_tmdb_for_credits_videos_and_recommendations(): void
    {
        $this->fakeMovie();

        $this->details()->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_contains(urldecode($request->url()), 'append_to_response=credits,videos,recommendations,watch/providers')
        );
    }

    public function test_the_youtube_trailer_is_embedded_and_preferred_over_teasers(): void
    {
        $this->fakeMovie();

        $this->details()
            ->assertOk()
            ->assertSee('youtube-nocookie.com/embed/trailerKey1', false)
            ->assertDontSee('teaserKey01', false)
            ->assertDontSee('vimeoKey001', false)
            ->assertSee('Trailer for Inception');
    }

    public function test_a_teaser_is_used_when_there_is_no_trailer(): void
    {
        $this->fakeMovie(['videos' => ['results' => [
            ['site' => 'YouTube', 'type' => 'Teaser', 'key' => 'teaserKey01'],
        ]]]);

        $this->details()->assertSee('youtube-nocookie.com/embed/teaserKey01', false);
    }

    public function test_no_trailer_section_when_tmdb_has_none(): void
    {
        $this->fakeMovie(['videos' => ['results' => []]]);

        $this->details()
            ->assertOk()
            ->assertDontSee('<iframe', false)
            ->assertDontSee('id="trailer"', false);
    }

    public function test_an_unsafe_video_key_is_never_embedded(): void
    {
        $this->fakeMovie(['videos' => ['results' => [
            ['site' => 'YouTube', 'type' => 'Trailer', 'key' => 'abc" onload="alert(1)'],
        ]]]);

        $this->details()
            ->assertOk()
            ->assertDontSee('<iframe', false);
    }

    public function test_recommendations_are_shown_and_link_to_their_pages(): void
    {
        $this->fakeMovie();

        $this->details()
            ->assertOk()
            ->assertSee('More like this')
            ->assertSee('Interstellar')
            ->assertSee(route('movies.show', ['id' => 157336]), false);
    }

    public function test_no_recommendations_section_when_tmdb_has_none(): void
    {
        $this->fakeMovie(['recommendations' => ['results' => []]]);

        $this->details()->assertOk()->assertDontSee('More like this');
    }

    public function test_cast_members_link_to_their_person_page(): void
    {
        $this->fakeMovie();

        $this->details()
            ->assertOk()
            ->assertSee(route('people.show', ['id' => 6193]), false);
    }
}
