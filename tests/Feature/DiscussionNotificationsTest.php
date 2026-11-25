<?php

namespace Tests\Feature;

use App\Models\DiscussionRoom;
use App\Models\User;
use App\Notifications\DiscussionMessageNotification;
use App\Services\DiscussionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** S3-18: discussion message notifications and anti-flood (FR-6, FR-7, FR-8). */
class DiscussionNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function room(User $creator, array $memberIds = []): DiscussionRoom
    {
        $room = DiscussionRoom::factory()->create(['created_by' => $creator->id]);
        $room->members()->attach($creator->id);
        if ($memberIds !== []) {
            $room->members()->attach($memberIds);
        }

        return $room;
    }

    // ---------- FR-6 / FR-7 / AC-5 ----------

    public function test_five_messages_leave_one_unread_row_with_a_count_of_five(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $room = $this->room($author, [$member->id]);

        for ($i = 0; $i < 5; $i++) {
            app(DiscussionService::class)->postMessage($room, $author, "Message {$i}");
        }

        $this->assertSame(1, $member->notifications()->count());
        $notification = $member->notifications()->first();
        $this->assertSame(DiscussionMessageNotification::class, $notification->type);
        $this->assertSame(5, $notification->data['count']);
        $this->assertNull($notification->read_at);

        // The author never notifies themselves.
        $this->assertSame(0, $author->notifications()->count());
    }

    public function test_reading_the_notification_lets_the_next_message_start_a_new_row(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $room = $this->room($author, [$member->id]);

        for ($i = 0; $i < 5; $i++) {
            app(DiscussionService::class)->postMessage($room, $author, "Message {$i}");
        }

        $member->notifications()->first()->markAsRead();

        app(DiscussionService::class)->postMessage($room, $author, 'Message 6');

        $this->assertSame(2, $member->notifications()->count());
        $latest = $member->unreadNotifications()->first();
        $this->assertSame(1, $latest->data['count']);
    }

    // ---------- FR-8 / AC-6 ----------

    public function test_a_blocked_room_member_is_not_notified(): void
    {
        $author = User::factory()->create();
        $blocked = User::factory()->create(['is_blocked' => true]);
        $room = $this->room($author, [$blocked->id]);

        app(DiscussionService::class)->postMessage($room, $author, 'Hello');

        $this->assertSame(0, $blocked->notifications()->count());
    }

    // ---------- FR-9 ----------

    public function test_opening_a_discussion_notification_redirects_to_the_room(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $room = $this->room($author, [$member->id]);

        app(DiscussionService::class)->postMessage($room, $author, 'Hello there');

        $notification = $member->notifications()->first();

        $this->actingAs($member)->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('discussions.show', $room));
        $this->assertNotNull($notification->fresh()->read_at);
    }
}
