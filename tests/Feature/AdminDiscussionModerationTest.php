<?php

namespace Tests\Feature;

use App\Models\DiscussionRoom;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDiscussionModerationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']));
        $admin->save();

        return $admin;
    }

    public function test_only_admins_can_access_discussion_moderation(): void
    {
        $room = DiscussionRoom::factory()->create();

        $this->get(route('admin.discussions.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.discussions.index'))
            ->assertForbidden();

        $this->patch(route('admin.discussions.close', $room))
            ->assertForbidden();

        $this->assertNull($room->fresh()->closed_at);
    }

    public function test_admin_can_filter_rooms_by_status_visibility_and_search(): void
    {
        $admin = $this->createAdmin();
        $closed = DiscussionRoom::factory()->create([
            'name' => 'Inception ending',
            'is_public' => false,
        ]);
        $closed->forceFill(['closed_at' => now(), 'closed_by' => $admin->id])->save();

        DiscussionRoom::factory()->create([
            'name' => 'Inception soundtrack',
            'is_public' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.discussions.index', [
            'status' => 'closed',
            'visibility' => 'private',
            'q' => 'Inception',
        ]))
            ->assertOk()
            ->assertSee('Inception ending')
            ->assertDontSee('Inception soundtrack');
    }

    public function test_admin_can_hide_and_restore_a_message(): void
    {
        $admin = $this->createAdmin();
        $secondAdmin = $this->createAdmin();
        $author = User::factory()->create();
        $room = DiscussionRoom::factory()->for($author, 'creator')->create([
            'is_public' => true,
        ]);
        $room->members()->attach($author->id);

        $body = '<script>alert("test")</script>';
        $message = $room->messages()->make(['body' => $body]);
        $message->user()->associate($author);
        $message->save();

        $this->actingAs($admin)->patch(route('admin.discussions.messages.hide', $message))
            ->assertRedirect();

        $hidden = $message->fresh();
        $this->assertTrue($hidden->is_hidden);
        $this->assertEquals($admin->id, $hidden->hidden_by);
        $this->assertNotNull($hidden->hidden_at);

        $this->actingAs($secondAdmin)->patch(route('admin.discussions.messages.hide', $message))
            ->assertRedirect();

        $this->assertEquals($admin->id, $message->fresh()->hidden_by);
        $this->assertEquals($hidden->hidden_at, $message->fresh()->hidden_at);

        $this->get(route('admin.discussions.show', [$room, 'q' => 'alert']))
            ->assertOk()
            ->assertSee($body)
            ->assertDontSee($body, false);

        $this->actingAs($author)->get(route('discussions.show', $room))
            ->assertOk()
            ->assertDontSee($body);

        $this->actingAs($secondAdmin)->patch(route('admin.discussions.messages.restore', $message))
            ->assertRedirect();

        $restored = $message->fresh();
        $this->assertFalse($restored->is_hidden);
        $this->assertEquals($secondAdmin->id, $restored->hidden_by);
        $this->assertNotNull($restored->hidden_at);

        $this->actingAs($author)->get(route('discussions.show', $room))
            ->assertOk()
            ->assertSee($body);
    }

    public function test_closing_a_room_stops_posts_until_it_is_reopened(): void
    {
        $admin = $this->createAdmin();
        $member = User::factory()->create();
        $room = DiscussionRoom::factory()->for($member, 'creator')->create([
            'is_public' => true,
        ]);
        $room->members()->attach($member->id);

        $this->actingAs($admin)->patch(route('admin.discussions.close', $room))
            ->assertRedirect();

        $this->assertNotNull($room->fresh()->closed_at);
        $this->assertEquals($admin->id, $room->fresh()->closed_by);

        $this->actingAs($member)->postJson(route('discussions.messages.store', $room), [
            'body' => 'This post should be refused.',
        ])->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.discussions.reopen', $room))
            ->assertRedirect();

        $this->assertNull($room->fresh()->closed_at);
        $this->assertNull($room->fresh()->closed_by);

        $this->actingAs($member)->postJson(route('discussions.messages.store', $room), [
            'body' => 'Posting is open again.',
        ])->assertCreated();
    }
}
