<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonPageTest extends TestCase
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

    private function fakePerson(array $overrides = []): void
    {
        Http::fake([
            'api.themoviedb.org/3/person/6193*' => Http::response(array_merge([
                'id' => 6193,
                'name' => 'Leonardo DiCaprio',
                'known_for_department' => 'Acting',
                'birthday' => '1974-11-11',
                'place_of_birth' => 'Los Angeles, California, USA',
                'biography' => 'An American actor and film producer.',
                'profile_path' => '/leo.jpg',
                'movie_credits' => [
                    'cast' => [
                        ['id' => 27205, 'title' => 'Inception', 'character' => 'Cobb', 'popularity' => 80],
                        ['id' => 597, 'title' => 'Titanic', 'character' => 'Jack Dawson', 'popularity' => 95],
                        ['id' => 597, 'title' => 'Titanic', 'character' => 'Jack Dawson', 'popularity' => 95],
                        ['id' => 11324, 'title' => 'Shutter Island', 'character' => 'Teddy Daniels', 'popularity' => 40],
                    ],
                    'crew' => [['id' => 1, 'title' => 'Produced Movie', 'job' => 'Producer', 'popularity' => 99]],
                ],
            ], $overrides), 200),
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('people.show', 6193))->assertRedirect(route('login'));
    }

    public function test_page_shows_the_persons_details_and_photo(): void
    {
        $this->fakePerson();

        $this->actingAs(User::factory()->create())
            ->get(route('people.show', 6193))
            ->assertOk()
            ->assertSee('Leonardo DiCaprio')
            ->assertSee('An American actor and film producer.')
            ->assertSee('11 Nov 1974 in Los Angeles, California, USA')
            ->assertSee('(age ', false)
            ->assertSee('https://image.tmdb.org/t/p/w500/leo.jpg', false);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'append_to_response=movie_credits'));
    }

    public function test_known_for_lists_acting_roles_most_popular_first_without_duplicates(): void
    {
        $this->fakePerson();

        $html = $this->actingAs(User::factory()->create())
            ->get(route('people.show', 6193))
            ->assertOk()
            ->assertSeeInOrder(['Titanic', 'Inception', 'Shutter Island'])
            ->assertSee('as Cobb')
            ->assertDontSee('Produced Movie')
            ->getContent();

        $this->assertSame(1, substr_count($html, '>Titanic<'));
        $this->assertStringContainsString(route('movies.show', ['id' => 27205]), $html);
    }

    public function test_directors_are_known_for_their_crew_work(): void
    {
        $this->fakePerson([
            'name' => 'Christopher Nolan',
            'known_for_department' => 'Directing',
            'movie_credits' => [
                'cast' => [['id' => 5, 'title' => 'Cameo Movie', 'character' => 'Himself', 'popularity' => 1]],
                'crew' => [['id' => 27205, 'title' => 'Inception', 'job' => 'Director', 'popularity' => 80]],
            ],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('people.show', 6193))
            ->assertOk()
            ->assertSee('Inception')
            ->assertSee('Director')
            ->assertDontSee('Cameo Movie');
    }

    public function test_missing_information_shows_not_available(): void
    {
        $this->fakePerson(['birthday' => null, 'biography' => '', 'profile_path' => null, 'movie_credits' => ['cast' => [], 'crew' => []]]);

        $html = $this->actingAs(User::factory()->create())
            ->get(route('people.show', 6193))
            ->assertOk()
            ->assertSee('No photo available')
            ->getContent();

        $this->assertGreaterThanOrEqual(3, substr_count($html, 'Not available'));
    }

    public function test_unknown_person_returns_404(): void
    {
        Http::fake(['api.themoviedb.org/3/person/*' => Http::response(['status_code' => 34], 404)]);

        $this->actingAs(User::factory()->create())
            ->get(route('people.show', 999999999))
            ->assertNotFound()
            ->assertSee('This person could not be found.');
    }

    public function test_tmdb_failure_shows_a_friendly_error(): void
    {
        Http::fake(['api.themoviedb.org/3/person/*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())
            ->get(route('people.show', 6193))
            ->assertStatus(503)
            ->assertSee('This page is temporarily unavailable');
    }

    public function test_biography_text_is_escaped(): void
    {
        $this->fakePerson(['biography' => '<script>alert(1)</script>']);

        $this->actingAs(User::factory()->create())
            ->get(route('people.show', 6193))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
