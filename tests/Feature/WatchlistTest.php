<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use App\Models\WatchHistory;
use App\Models\WatchlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WatchlistTest extends TestCase
{
    use RefreshDatabase;

    private function addToWatchlist(User $user, string $title = 'Test Movie'): WatchlistItem
    {
        $movie = Movie::factory()->create(['title' => $title]);

        return WatchlistItem::factory()
            ->for($user, 'user')
            ->for($movie, 'movie')
            ->create();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('watchlist.index'))->assertRedirect(route('login'));
    }

    public function test_empty_watchlist_shows_a_helpful_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('Your watchlist is empty');
    }

    public function test_user_sees_only_their_own_watchlist(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->addToWatchlist($user, 'My Movie');
        $this->addToWatchlist($other, 'Their Movie');

        $this->actingAs($user)
            ->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('My Movie')
            ->assertDontSee('Their Movie');
    }

    public function test_movie_titles_are_escaped(): void
    {
        $user = User::factory()->create();
        $this->addToWatchlist($user, '<b>Bold</b>');

        $this->actingAs($user)
            ->get(route('watchlist.index'))
            ->assertDontSee('<b>Bold</b>', false);
    }

    public function test_user_can_remove_a_movie_from_the_watchlist(): void
    {
        $user = User::factory()->create();
        $item = $this->addToWatchlist($user);

        $this->actingAs($user)
            ->delete(route('watchlist.destroy', ['item' => $item->id]))
            ->assertRedirect(route('watchlist.index'));

        $this->assertModelMissing($item);
        $this->assertModelExists($item->movie);
        $this->assertSame(0, WatchHistory::count());
    }

    public function test_user_cannot_remove_another_users_item(): void
    {
        $owner = User::factory()->create();
        $item = $this->addToWatchlist($owner);

        $this->actingAs(User::factory()->create())
            ->delete(route('watchlist.destroy', ['item' => $item->id]))
            ->assertNotFound();

        $this->assertModelExists($item);
    }

    public function test_marking_watched_adds_history_and_leaves_the_watchlist(): void
    {
        $user = User::factory()->create();
        $item = $this->addToWatchlist($user);

        $this->actingAs($user)
            ->post(route('watchlist.watched', ['item' => $item->id]))
            ->assertRedirect(route('watchlist.index'));

        $this->assertModelMissing($item);
        $this->assertDatabaseHas('watch_history', [
            'user_id' => $user->id,
            'movie_id' => $item->movie_id,
        ]);
    }

    public function test_user_cannot_mark_another_users_item_as_watched(): void
    {
        $owner = User::factory()->create();
        $item = $this->addToWatchlist($owner);

        $this->actingAs(User::factory()->create())
            ->post(route('watchlist.watched', ['item' => $item->id]))
            ->assertNotFound();

        $this->assertModelExists($item);
        $this->assertSame(0, WatchHistory::count());
    }

    public function test_guests_cannot_change_the_watchlist(): void
    {
        $item = $this->addToWatchlist(User::factory()->create());

        $this->delete(route('watchlist.destroy', ['item' => $item->id]))
            ->assertRedirect(route('login'));
        $this->post(route('watchlist.watched', ['item' => $item->id]))
            ->assertRedirect(route('login'));

        $this->assertModelExists($item);
    }

    public function test_watchlist_is_paginated(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 13) as $number) {
            $this->addToWatchlist($user, sprintf('Movie number %02d', $number));
        }

        $this->actingAs($user)
            ->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('Page 1 of 2')
            ->assertSee('Next');
    }
}
