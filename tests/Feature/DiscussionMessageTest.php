<?php

namespace Tests\Feature;

use App\Events\DiscussionMessagePosted;
use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/** S3-11: messages in a room (post, poll, paging, delete, closed, hidden, throttle, escaping). */
class DiscussionMessageTest extends TestCase
{
    use RefreshDatabase;

    private function roomWithMembers(User ...$members): DiscussionRoom
    {
        $room = DiscussionRoom::factory()->create(['created_by' => $members[0]->id, 'is_public' => true]);
        $room->members()->attach(collect($members)->pluck('id')->all());

        return $room;
    }

    private function message(DiscussionRoom $room, User $author, string $body = 'Hello'): DiscussionMessage
    {
        return DiscussionMessage::factory()->create([
            'discussion_room_id' => $room->id,
            'user_id' => $author->id,
            'body' => $body,
        ]);
    }

    public function test_member_posts_a_message_and_the_room_moves_up(): void
    {
        Event::fake([DiscussionMessagePosted::class]);
        $member = User::factory()->create();
        $room = $this->roomWithMembers($member);

        $this->actingAs($member)
            ->post(route('discussions.messages.store', $room), ['body' => 'The top keeps spinning!'])
            ->assertRedirect();

        $message = DiscussionMessage::firstOrFail();
        $this->assertSame('The top keeps spinning!', $message->body);
        $this->assertSame($member->id, (int) $message->user_id);
        $this->assertNotNull($room->fresh()->last_message_at);
        Event::assertDispatched(DiscussionMessagePosted::class, fn ($event) => $event->message->is($message));
    }

    public function test_posting_by_fetch_answers_201_json(): void
    {
        $member = User::factory()->create(['name' => 'Ali']);
        $room = $this->roomWithMembers($member);

        $this->actingAs($member)
            ->postJson(route('discussions.messages.store', $room), ['body' => 'Hi'])
            ->assertCreated()
            ->assertJsonPath('message.body', 'Hi')
            ->assertJsonPath('message.user.name', 'Ali')
            ->assertJsonPath('message.isMine', true);
    }

    public function test_body_is_required_and_limited(): void
    {
        $member = User::factory()->create();
        $room = $this->roomWithMembers($member);

        $this->actingAs($member)->postJson(route('discussions.messages.store', $room), ['body' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->actingAs($member)->postJson(route('discussions.messages.store', $room), ['body' => str_repeat('a', 1001)])
            ->assertUnprocessable()->assertJsonValidationErrors('body');
    }

    public function test_non_members_cannot_post(): void
    {
        $room = $this->roomWithMembers(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('discussions.messages.store', $room), ['body' => 'Let me in'])
            ->assertForbidden();

        $this->assertDatabaseCount('discussion_messages', 0);
    }

    public function test_closed_room_refuses_posts_and_hides_the_form(): void
    {
        $member = User::factory()->create();
        $room = $this->roomWithMembers($member);
        $room->forceFill(['closed_at' => now()])->save();

        $this->actingAs($member)
            ->postJson(route('discussions.messages.store', $room), ['body' => 'Anyone?'])
            ->assertForbidden()
            ->assertJsonPath('message', 'This room is closed.');

        $this->actingAs($member)
            ->get(route('discussions.show', $room))
            ->assertSee('This room was closed by a moderator')
            ->assertDontSee('data-message-form', false);
    }

    public function test_polling_returns_only_newer_messages(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $room = $this->roomWithMembers($member, $other);
        $messages = collect(range(1, 60))->map(fn ($i) => $this->message($room, $i % 2 ? $member : $other, "Message {$i}"));

        $after = $messages[54]->id; // message 55

        $response = $this->actingAs($member)
            ->getJson(route('discussions.messages.index', [$room, 'after' => $after]))
            ->assertOk()
            ->assertJsonCount(5, 'messages');

        $this->assertSame(['Message 56', 'Message 57', 'Message 58', 'Message 59', 'Message 60'], $response->json('messages.*.body'));
        $this->assertSame([false, true, false, true, false], $response->json('messages.*.isMine'));
    }

    public function test_room_page_shows_latest_fifty_and_loads_older(): void
    {
        $member = User::factory()->create();
        $room = $this->roomWithMembers($member);
        $messages = collect(range(1, 60))->map(fn ($i) => $this->message($room, $member, "Line number {$i}."));

        $this->actingAs($member)
            ->get(route('discussions.show', $room))
            ->assertOk()
            ->assertSee('Line number 11.')
            ->assertSee('Line number 60.')
            ->assertDontSee('Line number 10.')
            ->assertSee('Load older');

        $this->actingAs($member)
            ->get(route('discussions.show', [$room, 'before' => $messages[10]->id]))
            ->assertOk()
            ->assertSee('Line number 1.')
            ->assertSee('Line number 10.')
            ->assertDontSee('Line number 11.')
            ->assertDontSee('Load older');
    }

    public function test_message_text_is_escaped(): void
    {
        $member = User::factory()->create();
        $room = $this->roomWithMembers($member);
        $this->actingAs($member)->post(route('discussions.messages.store', $room), ['body' => '<img src=x onerror=alert(1)>']);

        $this->actingAs($member)
            ->get(route('discussions.show', $room))
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<img src=x onerror', false);

        // JSON carries the raw text; discussions.js writes it with textContent.
        $this->actingAs($member)
            ->getJson(route('discussions.messages.index', $room))
            ->assertJsonPath('messages.0.body', '<img src=x onerror=alert(1)>');
    }

    public function test_author_deletes_own_message_but_not_others(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $room = $this->roomWithMembers($author, $other);
        $message = $this->message($room, $author);

        $this->actingAs($other)
            ->delete(route('discussions.messages.destroy', [$room, $message]))
            ->assertForbidden();

        $this->actingAs($author)
            ->delete(route('discussions.messages.destroy', [$room, $message]))
            ->assertRedirect(route('discussions.show', $room));

        $this->assertModelMissing($message);
    }

    public function test_message_of_another_room_gives_404(): void
    {
        $author = User::factory()->create();
        $room = $this->roomWithMembers($author);
        $otherRoom = $this->roomWithMembers($author);
        $message = $this->message($otherRoom, $author);

        $this->actingAs($author)
            ->delete(route('discussions.messages.destroy', [$room, $message]))
            ->assertNotFound();
    }

    public function test_hidden_message_is_a_placeholder_for_members_and_full_for_admins(): void
    {
        $member = User::factory()->create();
        $room = $this->roomWithMembers($member);
        $this->message($room, $member, 'Rude words')->forceFill(['is_hidden' => true])->save();

        $this->actingAs($member)
            ->get(route('discussions.show', $room))
            ->assertSee('Message hidden by a moderator')
            ->assertDontSee('Rude words');
        $this->actingAs($member)
            ->getJson(route('discussions.messages.index', $room))
            ->assertJsonCount(0, 'messages');

        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']))->save();

        $this->actingAs($admin)
            ->get(route('discussions.show', $room))
            ->assertSee('Rude words');
    }

    public function test_posting_is_throttled_to_twenty_a_minute(): void
    {
        $member = User::factory()->create();
        $room = $this->roomWithMembers($member);

        for ($i = 1; $i <= 20; $i++) {
            $this->actingAs($member)
                ->postJson(route('discussions.messages.store', $room), ['body' => "Message {$i}"])
                ->assertCreated();
        }

        $this->actingAs($member)
            ->postJson(route('discussions.messages.store', $room), ['body' => 'Message 21'])
            ->assertTooManyRequests();
    }
}
