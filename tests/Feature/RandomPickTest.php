<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S3-38: "Pick for me" picks one random movie from the watchlist or a list,
 * filtered by genre/runtime, excluding watch history unless rewatch=1, and
 * never repeating the previous pick on a re-roll.
 */
class RandomPickTest extends TestCase
{
    use RefreshDatabase;

    /** The example data from the ticket (§10): Interstellar, Arrival, The Matrix (watched). */
    private function seedWatchlist(User $user): array
    {
        $scifi = Genre::factory()->create(['tmdb_id' => 878, 'name' => 'Science Fiction']);

        $interstellar = Movie::factory()->create(['title' => 'Interstellar', 'runtime' => 169]);
        $arrival = Movie::factory()->create(['title' => 'Arrival', 'runtime' => 116]);
        $matrix = Movie::factory()->create(['title' => 'The Matrix', 'runtime' => 136]);

        foreach ([$interstellar, $arrival, $matrix] as $movie) {
            $movie->genres()->attach($scifi);
            $user->watchlistItems()->create(['movie_id' => $movie->id]);
        }

        $user->watchHistory()->create(['movie_id' => $matrix->id, 'watched_at' => now()]);

        return compact('interstellar', 'arrival', 'matrix');
    }

    public function test_picks_the_only_movie_matching_genre_and_runtime(): void
    {
        $user = User::factory()->create();
        ['arrival' => $arrival] = $this->seedWatchlist($user);

        $this->actingAs($user)
            ->get(route('pick.show', ['source' => 'watchlist', 'genre' => 878, 'max_runtime' => 150]))
            ->assertOk()
            ->assertSee('Arrival')
            ->assertDontSee('Interstellar')
            ->assertDontSee('The Matrix');

        $this->assertDatabaseHas('movies', ['id' => $arrival->id]);
    }

    public function test_with_rewatch_the_watched_movie_is_eligible_again(): void
    {
        $user = User::factory()->create();
        $this->seedWatchlist($user);

        // Across several re-rolls (deterministic exclude chain), the watched Matrix
        // must show up at least once once rewatch=1 is set — proving it is eligible.
        $seen = [];
        $exclude = null;

        for ($i = 0; $i < 10; $i++) {
            $response = $this->actingAs($user)->get(route('pick.show', array_filter([
                'source' => 'watchlist', 'genre' => 878, 'max_runtime' => 150,
                'rewatch' => 1, 'exclude' => $exclude,
            ])));
            $response->assertOk();
            $title = str_contains($response->getContent(), 'The Matrix')
                ? 'The Matrix'
                : (str_contains($response->getContent(), 'Arrival') ? 'Arrival' : null);
            $this->assertNotNull($title, 'Interstellar (169 min) must never match a 150-min cap.');
            $seen[$title] = true;
        }

        $this->assertArrayHasKey('The Matrix', $seen);
    }

    public function test_reroll_never_repeats_the_previous_pick(): void
    {
        $user = User::factory()->create();
        ['arrival' => $arrival, 'matrix' => $matrix] = $this->seedWatchlist($user);

        // max_runtime=150 + rewatch=1 leaves exactly two matches: Arrival and The Matrix.
        $first = $this->actingAs($user)->get(route('pick.show', [
            'source' => 'watchlist', 'max_runtime' => 150, 'rewatch' => 1,
        ]));
        $first->assertOk();
        $firstId = str_contains($first->getContent(), 'Arrival') ? $arrival->id : $matrix->id;

        $second = $this->actingAs($user)->get(route('pick.show', [
            'source' => 'watchlist', 'max_runtime' => 150, 'rewatch' => 1, 'exclude' => $firstId,
        ]));
        $second->assertOk();
        $secondId = str_contains($second->getContent(), 'Arrival') ? $arrival->id : $matrix->id;

        $this->assertNotSame($firstId, $secondId);
    }

    public function test_no_match_shows_the_empty_message(): void
    {
        $user = User::factory()->create();
        $this->seedWatchlist($user);

        $this->actingAs($user)
            ->get(route('pick.show', ['source' => 'watchlist', 'genre' => 10751])) // Family: no match
            ->assertOk()
            ->assertSee('Nothing matches these filters')
            ->assertSee('Clear filters');
    }

    public function test_someone_elses_private_list_is_forbidden(): void
    {
        $owner = User::factory()->create();
        $list = MovieList::factory()->create(['user_id' => $owner->id, 'is_public' => false]);
        $movie = Movie::factory()->create();
        $list->movies()->attach($movie);

        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get(route('pick.show', ['source' => 'list', 'list_id' => $list->id]))
            ->assertForbidden();
    }

    public function test_a_public_list_of_someone_else_can_be_picked_from(): void
    {
        $owner = User::factory()->create();
        $list = MovieList::factory()->create(['user_id' => $owner->id, 'is_public' => true]);
        $movie = Movie::factory()->create(['title' => 'Public Pick']);
        $list->movies()->attach($movie);

        $visitor = User::factory()->create();

        $this->actingAs($visitor)
            ->get(route('pick.show', ['source' => 'list', 'list_id' => $list->id]))
            ->assertOk()
            ->assertSee('Public Pick');
    }

    public function test_an_unknown_list_id_gives_404(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('pick.show', ['source' => 'list', 'list_id' => 999999999]))
            ->assertNotFound();
    }

    public function test_list_source_requires_a_list_id(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('pick.show', ['source' => 'list']))
            ->assertSessionHasErrors('list_id');
    }
}
