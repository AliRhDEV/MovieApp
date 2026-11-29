<?php

namespace Tests\Feature;

use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Sprint3AhmadCrossFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_switches_change_the_profile_and_a_followers_feed_together(): void
    {
        $owner = User::factory()->create(['bio' => 'Private biography']);
        $viewer = User::factory()->create();
        $viewer->following()->attach($owner->id);
        $movie = Movie::factory()->create(['title' => 'Cross Test Movie']);
        $owner->reviews()->create(['movie_id' => $movie->id, 'rating' => 5, 'body' => 'Cross Test Review']);
        $owner->movieLists()->create(['title' => 'Cross Test List', 'is_public' => true]);

        $this->actingAs($viewer)->get(route('users.show', $owner))
            ->assertOk()->assertSee('Cross Test Movie')->assertSee('Cross Test List');
        $this->get(route('feed.index'))->assertOk()
            ->assertSee('Cross Test Movie')->assertSee('Cross Test List');

        $this->actingAs($owner)->patch(route('profile.privacy.update'), [])
            ->assertRedirect(route('profile.edit'));
        $this->assertFalse($owner->fresh()->is_profile_public);
        $this->actingAs($viewer)->get(route('users.show', $owner))
            ->assertOk()->assertSee('This profile is private')
            ->assertDontSee('Private biography')->assertDontSee('Cross Test Movie')->assertDontSee('Cross Test List');
        $this->get(route('feed.index'))->assertOk()
            ->assertDontSee('Cross Test Movie')->assertDontSee('Cross Test List');

        $this->actingAs($owner)->patch(route('profile.privacy.update'), ['is_profile_public' => '1'])
            ->assertRedirect(route('profile.edit'));
        $this->actingAs($viewer)->get(route('users.show', $owner))
            ->assertOk()->assertSee('Private biography')->assertSee('follower')
            ->assertDontSee('Cross Test Movie')->assertDontSee('Cross Test List');
        $this->get(route('feed.index'))->assertOk()
            ->assertDontSee('Cross Test Movie')->assertDontSee('Cross Test List');
    }

    public function test_deletion_clears_all_owned_activity_without_removing_other_members_data(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $movie = Movie::factory()->create();
        $review = Review::factory()->for($owner, 'user')->for($movie, 'movie')->create();
        $otherReview = Review::factory()->for($other, 'user')->for($movie, 'movie')->create();
        $list = $owner->movieLists()->create(['title' => 'Owned list', 'is_public' => true]);
        $list->movies()->attach($movie->id);
        $owner->following()->attach($other->id);
        $other->following()->attach($owner->id);
        $night = MovieNight::factory()->for($other, 'host')->create();
        $night->participants()->create(['user_id' => $owner->id]);
        $room = DiscussionRoom::factory()->for($other, 'creator')->create(['is_public' => true]);
        $message = $owner->discussionMessages()->create([
            'discussion_room_id' => $room->id, 'body' => 'Cross-test message',
        ]);

        $this->actingAs($owner)->delete(route('profile.destroy'), ['current_password' => 'incorrect'])
            ->assertSessionHasErrors('current_password');
        $this->assertModelExists($owner);
        $this->assertModelExists($review);
        $this->assertDatabaseHas('movie_night_participants', ['movie_night_id' => $night->id, 'user_id' => $owner->id]);

        $this->delete(route('profile.destroy'), ['current_password' => 'password'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertModelMissing($owner);
        $this->assertModelMissing($review);
        $this->assertModelMissing($list);
        $this->assertModelMissing($message);
        $this->assertDatabaseMissing('user_follows', ['follower_id' => $owner->id]);
        $this->assertDatabaseMissing('user_follows', ['following_id' => $owner->id]);
        $this->assertDatabaseMissing('movie_night_participants', ['movie_night_id' => $night->id, 'user_id' => $owner->id]);
        $this->assertModelExists($other);
        $this->assertModelExists($otherReview);
        $this->assertModelExists($night);
        $this->assertModelExists($room);
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_discussion_moderation_affects_member_views_and_posts_without_granting_admin_access(): void
    {
        $admin = User::factory()->for(Role::firstOrCreate(['name' => 'admin']), 'role')->create();
        $member = User::factory()->create();
        $room = DiscussionRoom::factory()->for($member, 'creator')->create(['is_public' => true]);
        $room->members()->attach($member->id);
        $message = $member->discussionMessages()->create([
            'discussion_room_id' => $room->id, 'body' => 'Hide this cross-test message',
        ]);

        $this->actingAs($member)->get(route('admin.discussions.index'))->assertForbidden();
        $this->patch(route('admin.discussions.messages.hide', $message))->assertForbidden();
        $this->assertFalse((bool) $message->fresh()->is_hidden);

        $this->actingAs($admin)->patch(route('admin.discussions.messages.hide', $message))
            ->assertRedirect();
        $this->actingAs($member)->get(route('discussions.show', $room))
            ->assertOk()->assertSee('Message hidden by a moderator')
            ->assertDontSee('Hide this cross-test message');

        $this->actingAs($admin)->patch(route('admin.discussions.close', $room))
            ->assertRedirect();
        $this->actingAs($member)->postJson(route('discussions.messages.store', $room), [
            'body' => 'This must not be posted',
        ])->assertForbidden();
        $this->assertDatabaseMissing('discussion_messages', ['discussion_room_id' => $room->id, 'body' => 'This must not be posted']);
        $this->get(route('admin.discussions.show', $room))->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.discussions.messages.restore', $message))->assertRedirect();
        $this->patch(route('admin.discussions.reopen', $room))->assertRedirect();
        $this->actingAs($member)->get(route('discussions.show', $room))
            ->assertOk()->assertSee('Hide this cross-test message');
    }
}
