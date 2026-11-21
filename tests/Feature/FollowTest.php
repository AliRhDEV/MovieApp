<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_follow_or_unfollow(): void
    {
        $target = User::factory()->create();

        $this->post(route('users.follow', ['user' => $target->id]))
            ->assertRedirect(route('login'));
        $this->delete(route('users.unfollow', ['user' => $target->id]))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('user_follows', 0);
    }

    public function test_member_can_follow_another_member(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create(['name' => 'Sara Movie']);

        $this->actingAs($member)
            ->post(route('users.follow', ['user' => $target->id]))
            ->assertRedirect(route('users.show', ['user' => $target->id]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('user_follows', [
            'follower_id' => $member->id,
            'following_id' => $target->id,
        ]);
    }

    public function test_following_twice_does_not_create_a_duplicate(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($member)->post(route('users.follow', ['user' => $target->id]));
        $this->actingAs($member)->post(route('users.follow', ['user' => $target->id]))
            ->assertRedirect(route('users.show', ['user' => $target->id]));

        $this->assertDatabaseCount('user_follows', 1);
    }

    public function test_member_cannot_follow_themselves(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->post(route('users.follow', ['user' => $member->id]))
            ->assertRedirect(route('users.show', ['user' => $member->id]))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('user_follows', 0);
    }

    public function test_cannot_follow_a_blocked_member(): void
    {
        $member = User::factory()->create();
        $blocked = User::factory()->create(['is_blocked' => true]);

        $this->actingAs($member)
            ->post(route('users.follow', ['user' => $blocked->id]))
            ->assertNotFound();

        $this->assertDatabaseCount('user_follows', 0);
    }

    public function test_unknown_member_returns_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('users.follow', ['user' => 99999]))
            ->assertNotFound();
    }

    public function test_member_can_unfollow(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();
        $member->following()->attach($target->id);

        $this->actingAs($member)
            ->delete(route('users.unfollow', ['user' => $target->id]))
            ->assertRedirect(route('users.show', ['user' => $target->id]))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('user_follows', [
            'follower_id' => $member->id,
            'following_id' => $target->id,
        ]);
    }

    public function test_unfollowing_someone_you_do_not_follow_is_harmless(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($member)
            ->delete(route('users.unfollow', ['user' => $target->id]))
            ->assertRedirect(route('users.show', ['user' => $target->id]));

        $this->assertDatabaseCount('user_follows', 0);
    }

    public function test_unfollow_only_removes_the_current_members_follow(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $target = User::factory()->create();
        $member->following()->attach($target->id);
        $other->following()->attach($target->id);

        $this->actingAs($member)->delete(route('users.unfollow', ['user' => $target->id]));

        $this->assertDatabaseHas('user_follows', [
            'follower_id' => $other->id,
            'following_id' => $target->id,
        ]);
        $this->assertDatabaseCount('user_follows', 1);
    }

    public function test_profile_shows_follow_button_for_other_members(): void
    {
        $target = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => $target->id]))
            ->assertOk()
            ->assertSee('Follow')
            ->assertDontSee('Unfollow');
    }

    public function test_profile_shows_unfollow_button_when_already_following(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();
        $member->following()->attach($target->id);

        $this->actingAs($member)
            ->get(route('users.show', ['user' => $target->id]))
            ->assertOk()
            ->assertSee('Unfollow');
    }

    public function test_own_profile_has_no_follow_button(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('users.show', ['user' => $member->id]))
            ->assertOk()
            ->assertDontSee('<form class="follow-form"', false);
    }

    public function test_follow_button_is_shown_on_private_profiles(): void
    {
        $private = User::factory()->create(['is_profile_public' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => $private->id]))
            ->assertOk()
            ->assertSee('<form class="follow-form"', false);
    }

    public function test_follower_counts_update_after_following(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($member)->post(route('users.follow', ['user' => $target->id]));

        $this->assertSame(1, $target->followers()->count());
        $this->assertSame(1, $member->following()->count());
    }
}
