<?php

namespace Tests\Feature;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\MovieNight;
use App\Models\MovieNightParticipant;
use App\Models\User;
use Database\Seeders\Sprint3DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Database\Seeders\DemoSeeder;

class Sprint3SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_columns_defaults_and_model_relations(): void
    {
        $this->assertTrue(Schema::hasColumns('movie_nights', ['description', 'cancelled_at', 'voting_closes_at']));
        $this->assertTrue(Schema::hasColumns('movie_night_participants', ['invited_by']));
        $this->assertTrue(Schema::hasColumns('discussion_rooms', ['closed_at', 'closed_by', 'last_message_at']));
        $this->assertTrue(Schema::hasColumns('discussion_messages', ['is_hidden', 'hidden_by', 'hidden_at']));
        $this->assertTrue(Schema::hasColumns('users', ['preferences_completed_at']));
        $this->assertTrue(Schema::hasColumns('calendar_sync_events', ['sequence']));
        $this->assertTrue(Schema::hasTable('discussion_room_members'));

        $host = User::factory()->create();
        $invitee = User::factory()->create();
        $night = MovieNight::factory()->for($host, 'host')->create();
        $participant = $night->participants()->create(['user_id' => $invitee->id, 'invited_by' => $host->id]);
        $this->assertSame('pending', $participant->fresh()->response);
        $this->assertTrue($participant->inviter->is($host));
        $room = DiscussionRoom::factory()->for($host, 'creator')->create();
        $room->members()->attach($invitee);
        $this->assertTrue($invitee->discussionRoomMemberships->contains($room));
        $message = $invitee->discussionMessages()->create(['discussion_room_id' => $room->id, 'body' => 'Sample']);
        $this->assertFalse($message->fresh()->is_hidden);
    }

    public function test_unique_memberships_cascades_and_nullable_moderator_foreign_keys(): void
    {
        $host = User::factory()->create();
        $invitee = User::factory()->create();
        $moderator = User::factory()->create();
        $night = MovieNight::factory()->for($host, 'host')->create();
        $participant = $night->participants()->create(['user_id' => $invitee->id, 'invited_by' => $moderator->id]);
        $room = DiscussionRoom::factory()->for($host, 'creator')->create(['closed_by' => $moderator->id]);
        $room->members()->attach($invitee);
        $message = $invitee->discussionMessages()->create([
            'discussion_room_id' => $room->id, 'body' => 'Hidden', 'is_hidden' => true, 'hidden_by' => $moderator->id,
        ]);

        try {
            $room->members()->attach($invitee);
            $this->fail('The same member was inserted twice.');
        } catch (QueryException $exception) {
            $this->assertNotNull($exception->getCode());
        }

        $moderator->delete();
        $this->assertNull($participant->fresh()->invited_by);
        $this->assertNull($room->fresh()->closed_by);
        $this->assertNull($message->fresh()->hidden_by);

        $room->delete();
        $this->assertSame(0, DB::table('discussion_room_members')->where('user_id', $invitee->id)->count());
        $this->assertNull($message->fresh());
        $invitee->delete();
        $this->assertNull(MovieNightParticipant::find($participant->id));
    }

    public function test_demo_seeding_twice_keeps_exact_data_and_preferences(): void
    {
        $this->seed(DemoSeeder::class);
        $this->assertSame(3, MovieNight::whereIn('title', ['Friday Sci-Fi Night', 'Classics Vote', 'Old classics'])->count());
        $this->assertSame(3, DiscussionRoom::whereIn('name', [
            'Inception: the ending explained', 'Interstellar science talk', 'Group 5 private room',
        ])->count());
        $privateRoom = DiscussionRoom::where('name', 'Group 5 private room')->firstOrFail();
        $this->assertSame(4, $privateRoom->members()->count());
        $this->assertSame(15, DiscussionMessage::whereIn('discussion_room_id', DiscussionRoom::whereIn('name', [
            'Inception: the ending explained', 'Interstellar science talk', 'Group 5 private room',
        ])->select('id'))->count());
        $this->assertSame(1, $privateRoom->messages()->where('is_hidden', true)->count());
        $this->assertSame(3, MovieNight::where('title', 'Classics Vote')->firstOrFail()->candidates()->count());
        $this->assertSame(2, MovieNight::where('title', 'Classics Vote')->firstOrFail()->participants()->whereHas('vote')->count());
        $this->assertSame(4, User::whereIn('email', [
            'demo-user-01@example.test', 'demo-user-02@example.test',
            'demo-user-03@example.test', 'demo-user-04@example.test',
        ])->whereHas('favoriteGenres')->whereHas('favoritePeople')->count());
        $before = [
            MovieNight::count(), DiscussionRoom::count(), DiscussionMessage::count(),
            DB::table('discussion_room_members')->count(), DB::table('movie_night_votes')->count(),
        ];
        $this->seed(Sprint3DemoSeeder::class);
        $this->assertSame($before, [
            MovieNight::count(), DiscussionRoom::count(), DiscussionMessage::count(),
            DB::table('discussion_room_members')->count(), DB::table('movie_night_votes')->count(),
        ]);
    }
}
