<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_change_privacy_and_the_edit_form_has_switches(): void
    {
        $this->patch(route('profile.privacy.update'))->assertRedirect(route('login'));

        $owner = User::factory()->create();
        $this->actingAs($owner)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Public profile')
            ->assertSee('Show my activity')
            ->assertSee(route('profile.privacy.update'), false);
    }

    public function test_unchecked_switches_are_false_and_only_the_signed_in_member_changes(): void
    {
        $owner = User::factory()->create(['bio' => 'Private bio']);
        $other = User::factory()->create();
        $viewer = User::factory()->create();
        $viewer->following()->attach($owner->id);
        Review::factory()->for($owner, 'user')
            ->for(Movie::factory()->create(['title' => 'Hidden Film']), 'movie')->create();

        $this->actingAs($owner)->patch(route('profile.privacy.update'), [
            'user_id' => $other->id,
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Your privacy settings have been updated.');

        $this->assertFalse($owner->fresh()->is_profile_public);
        $this->assertFalse($owner->fresh()->show_activity);
        $this->assertTrue($other->fresh()->is_profile_public);

        $this->actingAs($viewer)->get(route('users.show', $owner))
            ->assertSee('This profile is private')
            ->assertDontSee('Private bio')
            ->assertDontSee('Hidden Film');
        $this->get(route('users.followers', $owner))->assertForbidden();
        $this->get(route('users.following', $owner))->assertForbidden();
        $this->get(route('feed.index'))->assertDontSee('Hidden Film');

        $this->actingAs($owner)->get(route('users.show', $owner))
            ->assertSee('Private bio')->assertSee('Hidden Film');
        $admin = User::factory()->for(Role::firstOrCreate(['name' => 'admin']), 'role')->create();
        $this->actingAs($admin)->get(route('users.show', $owner))
            ->assertSee('Private bio')->assertSee('Hidden Film');
    }

    public function test_public_profile_can_hide_activity_and_invalid_boolean_is_rejected(): void
    {
        $owner = User::factory()->create(['bio' => 'Visible bio']);
        $viewer = User::factory()->create();
        $viewer->following()->attach($owner->id);
        Review::factory()->for($owner, 'user')
            ->for(Movie::factory()->create(['title' => 'Quiet Film']), 'movie')->create();

        $this->actingAs($owner)->patch(route('profile.privacy.update'), [
            'is_profile_public' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($owner->fresh()->is_profile_public);
        $this->assertFalse($owner->fresh()->show_activity);

        $this->actingAs($viewer)->get(route('users.show', $owner))
            ->assertSee('Visible bio')->assertDontSee('Quiet Film');
        $this->get(route('feed.index'))->assertDontSee('Quiet Film');

        $this->actingAs($owner)->patch(route('profile.privacy.update'), [
            'is_profile_public' => 'not-a-boolean',
            'show_activity' => '1',
        ])->assertSessionHasErrors('is_profile_public');
        $this->assertFalse($owner->fresh()->show_activity);
    }
}
