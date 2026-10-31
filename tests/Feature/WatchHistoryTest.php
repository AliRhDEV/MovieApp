<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use App\Models\WatchHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WatchHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function watched(User $user, string $title, string $when): WatchHistory
    {
        return WatchHistory::factory()
            ->for($user, 'user')
            ->for(Movie::factory()->create(['title' => $title]), 'movie')
            ->create(['watched_at' => $when]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('history.index'))->assertRedirect(route('login'));
    }

    public function test_empty_history_shows_a_helpful_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('history.index'))
            ->assertOk()
            ->assertSee('You have not watched anything yet');
    }

    public function test_history_shows_only_own_entries_newest_first(): void
    {
        $user = User::factory()->create();

        $this->watched($user, 'Older Movie', '2026-09-01 20:00:00');
        $this->watched($user, 'Newer Movie', '2026-10-01 20:00:00');
        $this->watched(User::factory()->create(), 'Someone Elses Movie', '2026-10-02 20:00:00');

        $this->actingAs($user)
            ->get(route('history.index'))
            ->assertOk()
            ->assertSeeInOrder(['Newer Movie', 'Older Movie'])
            ->assertDontSee('Someone Elses Movie');
    }

    public function test_the_same_movie_can_appear_more_than_once(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'Rewatched Movie']);

        foreach (['2026-09-01 20:00:00', '2026-10-01 20:00:00'] as $when) {
            WatchHistory::factory()
                ->for($user, 'user')
                ->for($movie, 'movie')
                ->create(['watched_at' => $when]);
        }

        $html = $this->actingAs($user)
            ->get(route('history.index'))
            ->assertOk()
            ->getContent();

        $this->assertSame(2, $user->watchHistory()->count());
        $this->assertSame(2, substr_count($html, 'Rewatched Movie</a>'));
    }

    public function test_marking_a_movie_watched_shows_it_in_history(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'Fresh Watch']);
        $item = $user->watchlistItems()->create(['movie_id' => $movie->id]);

        $this->actingAs($user)
            ->post(route('watchlist.watched', ['item' => $item->id]));

        $this->get(route('history.index'))
            ->assertOk()
            ->assertSee('Fresh Watch');
    }
}
