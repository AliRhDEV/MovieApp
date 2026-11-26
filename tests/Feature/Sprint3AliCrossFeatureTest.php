<?php

namespace Tests\Feature;

use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S3-20: an independent cross-check of Ali's four Sprint 3 tickets —
 * watchlist (S3-01), movie nights (S3-02) and discussion rooms (S3-11) —
 * run as the three journeys from the ticket (FR-1). TMDB is always faked
 * (BR-2) by pre-seeding the local Movie row, so no HTTP call is made.
 *
 * S3-04 (README/release notes) is not exercised here: it is a manual,
 * clean-clone check (FR-4), recorded separately in docs/s3-20-cross-test.md.
 */
class Sprint3AliCrossFeatureTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------
    // FR-1(a) — watchlist: add from the movie page and from search,
    // each appears once, mark one watched, it lands in history, remove.
    // ---------------------------------------------------------------

    public function test_watchlist_journey_add_once_mark_watched_and_remove(): void
    {
        $user = User::factory()->create();
        $inception = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
        $dune = Movie::factory()->create(['tmdb_id' => 693134, 'title' => 'Dune: Part Two']);

        // Added from the movie page.
        $this->actingAs($user)
            ->from(route('movies.show', 27205))
            ->post(route('watchlist.store'), ['tmdb_id' => 27205])
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHas('watchlist_status', 'Added "Inception" to your watchlist.');

        // Added from a search results page.
        $this->actingAs($user)
            ->from(route('movies.index', ['query' => 'dune']))
            ->post(route('watchlist.store'), ['tmdb_id' => 693134])
            ->assertRedirect(route('movies.index', ['query' => 'dune']))
            ->assertSessionHas('watchlist_status', 'Added "Dune: Part Two" to your watchlist.');

        // Clicking the same "add" again does not duplicate the row.
        $this->actingAs($user)
            ->from(route('movies.show', 27205))
            ->post(route('watchlist.store'), ['tmdb_id' => 27205])
            ->assertSessionHas('watchlist_status', '"Inception" is already in your watchlist.');

        $this->assertSame(2, $user->watchlistItems()->count());
        $this->actingAs($user)->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('Inception')
            ->assertSee('Dune: Part Two');

        // Mark Inception watched: it leaves the watchlist and appears in /history.
        $item = $user->watchlistItems()->whereHas('movie', fn ($q) => $q->where('tmdb_id', 27205))->firstOrFail();

        $this->actingAs($user)
            ->post(route('watchlist.watched', $item->id))
            ->assertRedirect(route('watchlist.index'))
            ->assertSessionHas('status', 'Inception was marked as watched.');

        $this->assertDatabaseMissing('watchlist_items', ['id' => $item->id]);
        $this->assertDatabaseHas('watch_history', ['user_id' => $user->id, 'movie_id' => $inception->id]);
        $this->actingAs($user)->get(route('history.index'))
            ->assertOk()
            ->assertSee('Inception');

        // Remove Dune by movie id — the only remaining watchlist row.
        $this->actingAs($user)
            ->delete(route('watchlist.remove', 693134))
            ->assertRedirect()
            ->assertSessionHas('watchlist_status', 'Removed "Dune: Part Two" from your watchlist.');

        $this->assertSame(0, $user->watchlistItems()->count());
        $this->assertDatabaseHas('movies', ['id' => $dune->id]); // the saved movie row itself is kept (S3-01).
    }

    // ---------------------------------------------------------------
    // FR-1(b) — a host creates and edits a night; a stranger is denied
    // on view, edit and cancel; the host cancels and it moves to Past.
    // ---------------------------------------------------------------

    public function test_movie_night_host_create_edit_stranger_denied_then_cancel_moves_to_past(): void
    {
        $host = User::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($host)
            ->post(route('movie-nights.store'), [
                'title' => 'Inception rewatch',
                'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
                'location' => "Host's place",
            ])
            ->assertRedirect();

        $night = MovieNight::where('host_user_id', $host->id)->firstOrFail();
        $this->assertSame('planning', $night->status);

        // Host edits it.
        $this->actingAs($host)
            ->put(route('movie-nights.update', $night), [
                'title' => 'Inception rewatch (moved)',
                'starts_at' => now()->addWeeks(2)->format('Y-m-d\TH:i'),
                'location' => "Host's new place",
            ])
            ->assertRedirect(route('movie-nights.show', $night));

        $this->assertSame('Inception rewatch (moved)', $night->fresh()->title);

        // A stranger (not host, not a participant) is denied on every write/read route.
        $this->actingAs($stranger)->get(route('movie-nights.show', $night))->assertForbidden();
        $this->actingAs($stranger)->get(route('movie-nights.edit', $night))->assertForbidden();
        $this->actingAs($stranger)
            ->post(route('movie-nights.cancel', $night), ['confirm_cancel' => '1'])
            ->assertForbidden();

        $this->assertSame('planning', $night->fresh()->status);

        // Host cancels; the night is still visible, as Cancelled, and moves to the Past tab.
        $this->actingAs($host)
            ->post(route('movie-nights.cancel', $night), ['confirm_cancel' => '1'])
            ->assertRedirect(route('movie-nights.show', $night))
            ->assertSessionHas('status', 'Movie night cancelled.');

        $night->refresh();
        $this->assertSame('cancelled', $night->status);
        $this->assertNotNull($night->cancelled_at);

        $pastIds = $this->actingAs($host)
            ->get(route('movie-nights.index', ['tab' => 'past']))
            ->viewData('nights')
            ->pluck('id');
        $this->assertTrue($pastIds->contains($night->id), 'Cancelled night did not move to the Past tab.');

        $hostingIds = $this->actingAs($host)
            ->get(route('movie-nights.index', ['tab' => 'hosting']))
            ->viewData('nights')
            ->pluck('id');
        $this->assertFalse($hostingIds->contains($night->id), 'Cancelled night is still listed under Hosting.');
    }

    // ---------------------------------------------------------------
    // FR-1(c) — a public and a private room on a movie; a non-member
    // cannot read or poll the private one; two members' messages come
    // back through the polling JSON in order; author-only deletion;
    // a closed room refuses new posts.
    // ---------------------------------------------------------------

    public function test_discussion_rooms_public_private_polling_order_deletion_and_closed_room(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
        $creator = User::factory()->create();
        $memberB = User::factory()->create();
        $outsider = User::factory()->create();

        // A public room: created, viewable without joining... actually viewing a public room needs no membership.
        $this->actingAs($creator)
            ->post(route('discussions.store', 27205), ['name' => 'General chat', 'is_public' => '1'])
            ->assertRedirect();
        $publicRoom = DiscussionRoom::where('is_public', true)->where('movie_id', $movie->id)->firstOrFail();

        $this->actingAs($outsider)->get(route('discussions.show', $publicRoom))->assertOk();

        // A private room, with memberB added directly (bypasses the follow-network
        // invite rule in DiscussionService::addMembers, which is out of scope here).
        $this->actingAs($creator)
            ->post(route('discussions.store', 27205), ['name' => 'Spoiler talk', 'is_public' => '0'])
            ->assertRedirect();
        $privateRoom = DiscussionRoom::where('is_public', false)->where('movie_id', $movie->id)->firstOrFail();
        $privateRoom->members()->attach($memberB->id);

        // A non-member cannot read the private room, nor poll its messages.
        $this->actingAs($outsider)->get(route('discussions.show', $privateRoom))->assertForbidden();
        $this->actingAs($outsider)->getJson(route('discussions.messages.index', $privateRoom))->assertForbidden();

        // Two members post; the polling JSON returns both, oldest first.
        $this->actingAs($creator)
            ->postJson(route('discussions.messages.store', $privateRoom), ['body' => 'First message'])
            ->assertCreated();
        $first = $privateRoom->messages()->first();

        $this->actingAs($memberB)
            ->postJson(route('discussions.messages.store', $privateRoom), ['body' => 'Second message'])
            ->assertCreated();

        $poll = $this->actingAs($memberB)
            ->getJson(route('discussions.messages.index', $privateRoom, ['after' => 0]))
            ->assertOk()
            ->json('messages');

        $this->assertCount(2, $poll);
        $this->assertSame('First message', $poll[0]['body']);
        $this->assertSame('Second message', $poll[1]['body']);
        // The body is sent raw: the client writes it with textContent, so an
        // injection attempt is never rendered as markup (manual check, FR-3).
        $this->assertSame('First message', $poll[0]['body']);

        // Only the author may delete their own message.
        $this->actingAs($memberB)
            ->delete(route('discussions.messages.destroy', [$privateRoom, $first->id]))
            ->assertForbidden();

        $this->actingAs($creator)
            ->delete(route('discussions.messages.destroy', [$privateRoom, $first->id]))
            ->assertRedirect();
        $this->assertDatabaseMissing('discussion_messages', ['id' => $first->id]);

        // A closed room refuses new posts, even from a member.
        $privateRoom->forceFill(['closed_at' => now()])->save();

        $this->actingAs($memberB)
            ->postJson(route('discussions.messages.store', $privateRoom), ['body' => 'Too late'])
            ->assertForbidden();
    }
}
