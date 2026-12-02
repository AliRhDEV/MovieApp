<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Sprint2AliCrossFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These journeys must remain runnable in CI without TMDB credentials.
        Http::fake();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']));
        $admin->save();

        return $admin;
    }

    public function test_follow_review_profile_feed_and_admin_moderation_work_together(): void
    {
        $author = User::factory()->create(['name' => 'Cross Test Author']);
        $viewer = User::factory()->create();
        $admin = $this->admin();
        $movie = Movie::factory()->create(['title' => 'Cross Test Movie']);
        MovieList::factory()->for($author, 'user')->create([
            'title' => 'Cross Test Public List',
            'is_public' => true,
        ]);

        $this->actingAs($author)
            ->post(route('reviews.store', ['id' => $movie->tmdb_id]), [
                'rating' => 5,
                'body' => 'Cross Test Review Body',
            ])->assertRedirect(route('movies.show', ['id' => $movie->tmdb_id]));

        $review = Review::where('user_id', $author->id)->where('movie_id', $movie->id)->firstOrFail();

        $this->actingAs($viewer)
            ->post(route('users.follow', ['user' => $author->id]))
            ->assertRedirect(route('users.show', ['user' => $author->id]));

        $this->actingAs($viewer)->get(route('users.show', ['user' => $author->id]))
            ->assertOk()->assertSee('Cross Test Review Body')->assertSee('Cross Test Public List');
        $this->actingAs($viewer)->get(route('feed.index'))
            ->assertOk()->assertSee('Cross Test Review Body')->assertSee('Cross Test Public List');

        $this->actingAs($viewer)->patch(route('admin.reviews.hide', $review))->assertForbidden();
        $this->assertFalse($review->fresh()->is_hidden);

        $this->actingAs($admin)->patch(route('admin.reviews.hide', $review))->assertRedirect();
        $this->assertTrue($review->fresh()->is_hidden);

        $this->actingAs($viewer)->get(route('users.show', ['user' => $author->id]))
            ->assertOk()->assertDontSee('Cross Test Review Body')->assertSee('Cross Test Public List');
        $this->actingAs($viewer)->get(route('feed.index'))
            ->assertOk()->assertDontSee('Cross Test Review Body')->assertSee('Cross Test Public List');

        $this->actingAs($admin)->patch(route('admin.reviews.restore', $review))->assertRedirect();
        $this->actingAs($viewer)->get(route('feed.index'))
            ->assertOk()->assertSee('Cross Test Review Body');

        $this->actingAs($viewer)
            ->delete(route('users.unfollow', ['user' => $author->id]))
            ->assertRedirect(route('users.show', ['user' => $author->id]));
        $this->actingAs($viewer)->get(route('feed.index'))
            ->assertOk()->assertDontSee('Cross Test Review Body')->assertDontSee('Cross Test Public List');

        Http::assertNothingSent();
    }

    public function test_admin_movie_changes_flow_through_watchlist_history_and_feed(): void
    {
        $author = User::factory()->create();
        $viewer = User::factory()->create();
        $admin = $this->admin();
        $movie = Movie::factory()->create(['title' => 'Old Cross Test Title']);
        $item = $author->watchlistItems()->create(['movie_id' => $movie->id]);

        $this->actingAs($author)
            ->post(route('reviews.store', ['id' => $movie->tmdb_id]), [
                'rating' => 4,
                'body' => 'Review of managed movie',
            ])->assertRedirect();
        $this->actingAs($viewer)->post(route('users.follow', ['user' => $author->id]))
            ->assertRedirect();

        $this->actingAs($author)->put(route('admin.movies.update', $movie), [
            'title' => 'New Cross Test Title',
        ])->assertForbidden();

        $this->actingAs($admin)->put(route('admin.movies.update', $movie), [
            'title' => 'New Cross Test Title',
        ])->assertRedirect(route('admin.movies.index'));

        $this->actingAs($author)->get(route('watchlist.index'))
            ->assertOk()->assertSee('New Cross Test Title')->assertDontSee('Old Cross Test Title');
        $this->actingAs($viewer)->get(route('feed.index'))
            ->assertOk()->assertSee('New Cross Test Title')->assertSee('Review of managed movie');

        $this->actingAs($author)
            ->post(route('watchlist.watched', ['item' => $item->id]))
            ->assertRedirect(route('watchlist.index'));
        $this->actingAs($author)->get(route('history.index'))
            ->assertOk()->assertSee('New Cross Test Title');
        $this->assertDatabaseMissing('watchlist_items', ['id' => $item->id]);

        $this->actingAs($admin)
            ->delete(route('admin.movies.destroy', $movie), ['confirm_delete' => 1])
            ->assertRedirect(route('admin.movies.index'));

        // The test shares one session: drop the admin's «deleted» flash before the author looks.
        $this->flushSession();
        $this->actingAs($author)->get(route('history.index'))
            ->assertOk()->assertDontSee('New Cross Test Title');
        $this->actingAs($viewer)->get(route('feed.index'))
            ->assertOk()->assertDontSee('Review of managed movie');
        $this->assertDatabaseMissing('movies', ['id' => $movie->id]);
        $this->assertDatabaseMissing('watch_history', ['movie_id' => $movie->id]);

        Http::assertNothingSent();
    }
}
