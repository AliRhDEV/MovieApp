<?php

namespace Tests\Feature;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** S3-11: discussion rooms (create, list, join, leave, members, privacy). */
class DiscussionRoomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.token' => 'test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);

        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205,
                'title' => 'Inception',
                'overview' => 'A thief who steals secrets.',
                'release_date' => '2010-07-15',
                'runtime' => 148,
                'poster_path' => null,
                'vote_average' => 8.4,
                'original_language' => 'en',
                'genres' => [['id' => 28, 'name' => 'Action']],
                'credits' => ['cast' => [], 'crew' => []],
                'videos' => ['results' => []],
                'recommendations' => ['results' => []],
            ]),
            'api.themoviedb.org/3/movie/999999999*' => Http::response(['status_code' => 34], 404),
        ]);
    }

    private function inception(): Movie
    {
        return Movie::where('tmdb_id', 27205)->first()
            ?? Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
    }

    private function room(User $creator, bool $public = true, ?Movie $movie = null, string $name = 'The ending explained'): DiscussionRoom
    {
        $room = DiscussionRoom::factory()->create([
            'created_by' => $creator->id,
            'movie_id' => ($movie ?? $this->inception())->id,
            'is_public' => $public,
            'name' => $name,
        ]);
        $room->members()->attach($creator->id);

        return $room;
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']));
        $admin->save();

        return $admin;
    }

    public function test_member_creates_a_public_room_from_the_movie_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('movies.show', 27205))
            ->post(route('discussions.store', ['id' => 27205]), [
                'name' => 'Inception: the ending explained',
                'is_public' => '1',
            ]);

        $room = DiscussionRoom::firstOrFail();
        $response->assertRedirect(route('discussions.show', $room));

        $this->assertSame('Inception', $room->movie->title);
        $this->assertTrue($room->is_public);
        $this->assertSame($user->id, (int) $room->created_by);
        $this->assertTrue($room->members()->whereKey($user->id)->exists());
    }

    public function test_room_name_is_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('discussions.store', ['id' => 27205]), ['name' => 'ab'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('discussion_rooms', 0);
    }

    public function test_unknown_movie_creates_no_room(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('discussions.store', ['id' => 999999999]), ['name' => 'Nothing here'])
            ->assertSessionHas('discussion_error', 'This movie could not be found.');

        $this->assertDatabaseCount('discussion_rooms', 0);
    }

    public function test_movie_page_lists_visible_rooms_only(): void
    {
        $owner = User::factory()->create();
        $movie = $this->inception();
        $this->room($owner, true, $movie, 'Public chat about the top');
        $this->room($owner, false, $movie, 'Secret friends room');

        $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertSee('Public chat about the top')
            ->assertDontSee('Secret friends room')
            ->assertSee('All discussions (1)');

        $this->actingAs($owner)
            ->get(route('movies.show', 27205))
            ->assertSee('Secret friends room')
            ->assertSee('All discussions (2)');
    }

    public function test_movie_page_shows_five_rooms_but_counts_all_the_visible_ones(): void
    {
        $owner = User::factory()->create();
        $movie = $this->inception();
        foreach (range(1, 7) as $number) {
            $this->room($owner, true, $movie, "Public room {$number}");
        }
        $this->room($owner, false, $movie, 'Secret friends room');

        $response = $this->actingAs(User::factory()->create())
            ->get(route('movies.show', 27205))
            ->assertOk()
            ->assertDontSee('Secret friends room')
            ->assertSee('All discussions (7)');

        $this->assertCount(5, $response->viewData('discussionRooms'));

        $this->actingAs($owner)
            ->get(route('movies.show', 27205))
            ->assertSee('All discussions (8)');
    }

    public function test_member_joins_a_public_room_once(): void
    {
        $room = $this->room(User::factory()->create());
        $member = User::factory()->create();

        $this->actingAs($member)->post(route('discussions.join', $room))
            ->assertRedirect(route('discussions.show', $room));
        $this->actingAs($member)->post(route('discussions.join', $room));

        $this->assertSame(1, $room->members()->whereKey($member->id)->count());
    }

    public function test_private_room_cannot_be_joined_or_opened_by_outsiders(): void
    {
        $room = $this->room(User::factory()->create(), false);
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->post(route('discussions.join', $room))->assertForbidden();
        $this->actingAs($outsider)->get(route('discussions.show', $room))->assertForbidden();
        $this->actingAs($outsider)->getJson(route('discussions.messages.index', $room))->assertForbidden();
    }

    public function test_admin_can_open_any_private_room(): void
    {
        $room = $this->room(User::factory()->create(), false, null, 'Hidden from others');

        $this->actingAs($this->admin())
            ->get(route('discussions.show', $room))
            ->assertOk()
            ->assertSee('Hidden from others');
    }

    public function test_member_leaves_but_creator_cannot(): void
    {
        $creator = User::factory()->create();
        $room = $this->room($creator);
        $member = User::factory()->create();
        $room->members()->attach($member->id);

        $this->actingAs($member)->delete(route('discussions.leave', $room))
            ->assertRedirect(route('discussions.index'));
        $this->assertFalse($room->members()->whereKey($member->id)->exists());

        $this->actingAs($creator)->delete(route('discussions.leave', $room))->assertForbidden();
    }

    public function test_creator_adds_only_members_from_their_follow_network(): void
    {
        $creator = User::factory()->create();
        $friend = User::factory()->create(['name' => 'Friend']);
        $stranger = User::factory()->create(['name' => 'Stranger']);
        $creator->following()->attach($friend->id);
        $room = $this->room($creator, false);

        $this->actingAs($creator)
            ->from(route('discussions.show', $room))
            ->post(route('discussions.members.store', $room), ['user_ids' => [$friend->id, $stranger->id]])
            ->assertRedirect(route('discussions.show', $room))
            ->assertSessionHas('status', 'Added Friend. You can only add members you follow or who follow you.');

        $this->assertTrue($room->members()->whereKey($friend->id)->exists());
        $this->assertFalse($room->members()->whereKey($stranger->id)->exists());
    }

    public function test_only_the_creator_of_a_private_room_manages_members(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();
        $publicRoom = $this->room($creator, true);
        $privateRoom = $this->room($creator, false);
        $privateRoom->members()->attach($member->id);

        $this->actingAs($member)
            ->post(route('discussions.members.store', $privateRoom), ['user_ids' => [$creator->id]])
            ->assertForbidden();

        $this->actingAs($creator)
            ->post(route('discussions.members.store', $publicRoom), ['user_ids' => [$member->id]])
            ->assertForbidden();
    }

    public function test_discussions_page_lists_my_rooms_newest_activity_first(): void
    {
        $user = User::factory()->create();
        $old = $this->room($user, true, null, 'Older room');
        $old->forceFill(['last_message_at' => now()->subDay()])->save();
        $new = $this->room($user, true, Movie::factory()->create(), 'Newer room');
        $new->forceFill(['last_message_at' => now()])->save();
        $this->room(User::factory()->create(), true, Movie::factory()->create(), 'Not my room');

        $this->actingAs($user)
            ->get(route('discussions.index'))
            ->assertOk()
            ->assertSeeInOrder(['Newer room', 'Older room'])
            ->assertDontSee('Not my room');
    }

    public function test_room_of_a_deleted_movie_is_kept_under_general(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create();
        $room = $this->room($user, true, $movie, 'Orphan room');

        $movie->delete();

        $this->assertNull($room->fresh()->movie_id);
        $this->actingAs($user)
            ->get(route('discussions.index'))
            ->assertSee('General');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $room = $this->room(User::factory()->create());

        $this->get(route('discussions.index'))->assertRedirect(route('login'));
        $this->get(route('discussions.show', $room))->assertRedirect(route('login'));
    }

    public function test_account_menu_links_to_discussions(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('discussions.index'))
            ->assertSee(route('discussions.index'), false)
            ->assertSee('<meta name="csrf-token"', false);
    }

    public function test_room_page_shows_messages_and_join_button_for_readers(): void
    {
        $room = $this->room(User::factory()->create());
        DiscussionMessage::factory()->create(['discussion_room_id' => $room->id, 'body' => 'The top keeps spinning!']);

        $this->actingAs(User::factory()->create())
            ->get(route('discussions.show', $room))
            ->assertOk()
            ->assertSee('The top keeps spinning!')
            ->assertSee('Join room')
            ->assertDontSee('data-message-form', false);
    }
}
