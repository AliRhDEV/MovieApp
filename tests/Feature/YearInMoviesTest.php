<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Person;
use App\Models\User;
use App\Services\YearStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** S3-21: «My year in movies» statistics page. */
class YearInMoviesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-22 12:00:00', 'Asia/Beirut'));
    }

    /** Record a watch at a Beirut date and time (stored in UTC like the app does). */
    private function watch(User $user, Movie $movie, string $beirutTime): void
    {
        $user->watchHistory()->create([
            'movie_id' => $movie->id,
            'watched_at' => CarbonImmutable::parse($beirutTime, 'Asia/Beirut')->utc(),
        ]);
    }

    private function review(User $user, Movie $movie, int $rating, string $beirutTime = '2026-06-01 12:00'): void
    {
        $review = $user->reviews()->create(['movie_id' => $movie->id, 'rating' => $rating, 'body' => 'Example review']);
        DB::table('reviews')->where('id', $review->id)
            ->update(['created_at' => CarbonImmutable::parse($beirutTime, 'Asia/Beirut')->utc()]);
    }

    /**
     * The §10 example: 14 movies, 16 watches, 37.5 hours, Drama 8, Science Fiction 5,
     * average 3.9★, longest streak 3 days (8–10 Nov).
     */
    private function exampleMember(): User
    {
        $user = User::factory()->create(['name' => 'Demo User 03']);
        $drama = Genre::factory()->create(['name' => 'Drama']);
        $sciFi = Genre::factory()->create(['name' => 'Science Fiction']);

        $movies = collect(range(1, 14))->map(fn ($i) => Movie::factory()->create([
            'title' => "Movie {$i}",
            'runtime' => match ($i) {
                13 => 135, 14 => 150, default => 140
            },
        ]));

        // Drama: movies 1–6 once + movie 13 twice = 8. Science Fiction: 7–9 once + movie 14 twice = 5.
        foreach ([1, 2, 3, 4, 5, 6, 13] as $i) {
            $movies[$i - 1]->genres()->attach($drama->id);
        }
        foreach ([7, 8, 9, 14] as $i) {
            $movies[$i - 1]->genres()->attach($sciFi->id);
        }

        $dates = [
            '2026-01-05', '2026-02-03', '2026-02-20', '2026-03-10', '2026-04-01', '2026-05-05',
            '2026-06-07', '2026-07-09', '2026-08-11', '2026-09-13', '2026-10-15',
            '2026-11-08', '2026-11-09', '2026-11-10', '2026-11-15', '2026-11-20',
        ];
        // Movies 1–12 once, 13 and 14 twice: 16 watches, 12×140 + 2×135 + 2×150 = 2250 minutes = 37.5 h.
        $watchOrder = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 13, 14, 14];
        foreach ($watchOrder as $index => $movieNumber) {
            $this->watch($user, $movies[$movieNumber - 1], $dates[$index].' 21:00');
        }

        // Ten reviews averaging 39 / 10 = 3.9.
        foreach ([5, 5, 4, 4, 4, 4, 4, 3, 3, 3] as $index => $rating) {
            $this->review($user, $movies[$index], $rating);
        }

        return $user;
    }

    public function test_example_member_sees_the_expected_numbers(): void
    {
        $user = $this->exampleMember();

        $stats = app(YearStatsService::class)->forUser($user, 2026);

        $this->assertSame(14, $stats['movies']);
        $this->assertSame(16, $stats['watches']);
        $this->assertSame(37.5, $stats['hours']);
        $this->assertSame(['Drama' => 8, 'Science Fiction' => 5], $stats['genres']);
        $this->assertSame(3.9, $stats['averageRating']);
        $this->assertSame([1 => 0, 2 => 0, 3 => 3, 4 => 5, 5 => 2], $stats['ratingDistribution']);
        $this->assertSame(['days' => 3, 'from' => '2026-11-08', 'to' => '2026-11-10'], $stats['streak']);
        $this->assertSame(5, $stats['months'][11]);
        $this->assertSame(2, $stats['months'][2]);

        $this->actingAs($user)->get(route('stats.year', ['year' => 2026]))
            ->assertOk()
            ->assertSee('My 2026 in movies')
            ->assertSee('37.5')
            ->assertSee('3.9★')
            ->assertSee('16 watches with rewatches')
            ->assertSee('8 Nov – 10 Nov')
            ->assertSee('Watches per month')
            ->assertSee('<table class="sr-only">', false);
    }

    public function test_default_year_is_the_current_year(): void
    {
        $this->actingAs(User::factory()->create())->get('/me/year')
            ->assertOk()->assertSee('My 2026 in movies');
    }

    public function test_unknown_runtime_counts_as_zero_hours_with_a_note(): void
    {
        $user = User::factory()->create();
        $this->watch($user, Movie::factory()->create(['runtime' => null]), '2026-03-01 20:00');
        $this->watch($user, Movie::factory()->create(['runtime' => 90]), '2026-03-05 20:00');

        $stats = app(YearStatsService::class)->forUser($user, 2026);
        $this->assertSame(2, $stats['movies']);
        $this->assertSame(1.5, $stats['hours']);

        $this->actingAs($user)->get(route('stats.year', ['year' => 2026]))
            ->assertSee('1 watch with unknown runtime counted as 0 h');
    }

    public function test_people_section_is_shown_only_with_credit_data(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create();
        $this->watch($user, $movie, '2026-04-01 20:00');

        $this->actingAs($user)->get(route('stats.year', ['year' => 2026]))
            ->assertOk()->assertDontSee('Your people');

        $actor = Person::factory()->create(['name' => 'Leonardo DiCaprio']);
        $director = Person::factory()->create(['name' => 'Christopher Nolan']);
        DB::table('movie_credits')->insert([
            ['movie_id' => $movie->id, 'person_id' => $actor->id, 'credit_type' => 'actor', 'created_at' => now(), 'updated_at' => now()],
            ['movie_id' => $movie->id, 'person_id' => $director->id, 'credit_type' => 'director', 'created_at' => now(), 'updated_at' => now()],
        ]);
        app(YearStatsService::class)->forget($user->id);

        $this->actingAs($user)->get(route('stats.year', ['year' => 2026]))
            ->assertSee('Your people')
            ->assertSee('Leonardo DiCaprio')
            ->assertSee('Christopher Nolan')
            // The person page takes a TMDB id, never the local people.id (review of PR 67).
            ->assertSee('href="'.route('people.show', $actor->tmdb_id).'"', false)
            ->assertSee('href="'.route('people.show', $director->tmdb_id).'"', false)
            ->assertDontSee('href="'.route('people.show', $actor->id).'"', false);
    }

    public function test_person_without_tmdb_id_is_shown_without_a_link(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create();
        $this->watch($user, $movie, '2026-04-01 20:00');
        $actor = Person::factory()->create(['name' => 'Local Only Actor', 'tmdb_id' => null]);
        DB::table('movie_credits')->insert([
            'movie_id' => $movie->id, 'person_id' => $actor->id, 'credit_type' => 'actor', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($user)->get(route('stats.year', ['year' => 2026]))
            ->assertSee('Local Only Actor')
            ->assertDontSee('href="'.route('people.show', $actor->id).'"', false);
    }

    public function test_years_out_of_range_give_404(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/me/year/1999')->assertNotFound();
        $this->actingAs($user)->get('/me/year/2027')->assertNotFound();
        $this->actingAs($user)->get('/me/year/abc')->assertNotFound();
    }

    public function test_year_without_data_shows_the_empty_state(): void
    {
        $this->actingAs(User::factory()->create())->get(route('stats.year', ['year' => 2024]))
            ->assertOk()
            ->assertSee('Nothing logged in 2024 yet.')
            ->assertSee(route('movies.index'), false);
    }

    public function test_member_sees_only_their_own_numbers(): void
    {
        $this->exampleMember();
        $other = User::factory()->create();
        $this->watch($other, Movie::factory()->create(['runtime' => 100, 'title' => 'Only Mine']), '2026-05-01 20:00');

        $stats = app(YearStatsService::class)->forUser($other, 2026);
        $this->assertSame(1, $stats['movies']);
        $this->assertSame(1, $stats['watches']);

        $this->actingAs($other)->get(route('stats.year', ['year' => 2026]))
            ->assertSee('Only Mine')
            ->assertDontSee('Movie 14');
    }

    public function test_the_year_is_counted_in_beirut_time(): void
    {
        $user = User::factory()->create();
        // 00:30 on 1 January in Beirut is still 31 December in UTC.
        $this->watch($user, Movie::factory()->create(), '2026-01-01 00:30');

        $this->assertSame(1, app(YearStatsService::class)->forUser($user, 2026)['months'][1]);
        $this->assertSame(0, app(YearStatsService::class)->forUser($user, 2025)['watches']);
    }

    public function test_year_switcher_counts_years_in_beirut_time(): void
    {
        $user = User::factory()->create();
        // Beirut 00:30 on 1 Jan 2025 = UTC 22:30 on 31 Dec 2024: the switcher must offer 2025, not 2024.
        $this->watch($user, Movie::factory()->create(), '2025-01-01 00:30');

        $years = app(YearStatsService::class)->forUser($user, 2026)['years'];

        $this->assertContains(2025, $years);
        $this->assertNotContains(2024, $years);
    }

    public function test_stats_use_at_most_eight_queries(): void
    {
        $user = $this->exampleMember();

        DB::enableQueryLog();
        app(YearStatsService::class)->forUser($user, 2026);

        $this->assertLessThanOrEqual(8, count(DB::getQueryLog()));
    }

    public function test_cache_is_cleared_when_a_movie_is_watched_or_reviewed(): void
    {
        $user = User::factory()->create();
        $service = app(YearStatsService::class);
        $this->assertSame(0, $service->forUser($user, 2026)['watches']);

        $movie = Movie::factory()->create();
        $this->watch($user, $movie, '2026-11-01 20:00');
        $this->assertSame(1, $service->forUser($user, 2026)['watches']);

        $this->review($user, $movie, 4, '2026-11-01 21:00');
        $this->assertSame(4.0, $service->forUser($user, 2026)['averageRating']);
    }

    public function test_links_from_history_and_menu_and_guests_redirected(): void
    {
        $this->get('/me/year')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get(route('history.index'))
            ->assertSee(route('stats.year'), false)
            ->assertSee('My year in movies');
    }
}
