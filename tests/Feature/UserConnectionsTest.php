<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserConnectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_followers_and_following_pages_match_profile_counts_and_exclude_blocked_users(): void
    {
        $profile = User::factory()->create(['name' => 'Movie Fan']);
        $fanOne = User::factory()->create(['name' => 'Visible Fan One']);
        $fanTwo = User::factory()->create(['name' => 'Visible Fan Two']);
        $followee = User::factory()->create(['name' => 'Visible Followee']);
        $blockedFan = User::factory()->create(['name' => 'Blocked Fan', 'is_blocked' => true]);
        $blockedFollowee = User::factory()->create(['name' => 'Blocked Followee', 'is_blocked' => true]);

        $fanOne->following()->attach($profile->id);
        $fanTwo->following()->attach($profile->id);
        $blockedFan->following()->attach($profile->id);
        $profile->following()->attach([$followee->id, $blockedFollowee->id]);

        $this->actingAs($fanOne)
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSeeInOrder(['2', 'followers', '1', 'following'])
            ->assertSee(route('users.followers', ['user' => $profile->id]), false)
            ->assertSee(route('users.following', ['user' => $profile->id]), false);

        $this->get(route('users.followers', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('2 followers')
            ->assertSee('Visible Fan One')
            ->assertSee('Visible Fan Two')
            ->assertSee(route('users.show', ['user' => $fanOne->id]), false)
            ->assertDontSee('Blocked Fan');

        $this->get(route('users.following', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('1 following')
            ->assertSee('Visible Followee')
            ->assertSee(route('users.show', ['user' => $followee->id]), false)
            ->assertDontSee('Blocked Followee');
    }

    public function test_private_connections_are_only_visible_to_the_owner_and_admin(): void
    {
        $private = User::factory()->create(['is_profile_public' => false]);
        $viewer = User::factory()->create();
        $viewer->following()->attach($private->id);

        $this->actingAs($viewer)
            ->get(route('users.followers', ['user' => $private->id]))
            ->assertForbidden();
        $this->get(route('users.following', ['user' => $private->id]))
            ->assertForbidden();
        $this->get(route('users.show', ['user' => $private->id]))
            ->assertDontSee(route('users.followers', ['user' => $private->id]), false);

        $this->actingAs($private)
            ->get(route('users.followers', ['user' => $private->id]))
            ->assertOk()
            ->assertSee($viewer->name);

        $admin = User::factory()
            ->for(Role::firstOrCreate(['name' => 'admin']), 'role')
            ->create();
        $this->actingAs($admin)
            ->get(route('users.following', ['user' => $private->id]))
            ->assertOk();
    }

    public function test_follower_count_uses_singular_only_for_one_follower(): void
    {
        $profile = User::factory()->create();
        $fan = User::factory()->create();

        $this->actingAs($fan)
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSeeText('0 followers');

        $fan->following()->attach($profile->id);

        $this->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSeeText('1 follower')
            ->assertDontSeeText('1 followers');

        $this->get(route('users.followers', ['user' => $profile->id]))
            ->assertOk()
            ->assertSeeText('1 follower')
            ->assertDontSeeText('1 followers');
    }

    public function test_guests_are_redirected_and_missing_profiles_are_not_found(): void
    {
        $profile = User::factory()->create();

        $this->get(route('users.followers', ['user' => $profile->id]))
            ->assertRedirect(route('login'));
        $this->get(route('users.following', ['user' => $profile->id]))
            ->assertRedirect(route('login'));

        $this->actingAs($profile)
            ->get(route('users.followers', ['user' => 99999]))
            ->assertNotFound();
        $this->get(route('users.following', ['user' => 99999]))
            ->assertNotFound();
    }

    public function test_follower_pages_are_paginated(): void
    {
        $profile = User::factory()->create();

        for ($index = 1; $index <= 21; $index++) {
            $fan = User::factory()->create(['name' => sprintf('Fan %02d', $index)]);
            $fan->following()->attach($profile->id);
        }

        $this->actingAs($profile)
            ->get(route('users.followers', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('21 followers')
            ->assertSee('Fan 01')
            ->assertDontSee('Fan 21')
            ->assertSee('Next');

        $this->get(route('users.followers', ['user' => $profile->id, 'page' => 2]))
            ->assertOk()
            ->assertSee('Fan 21')
            ->assertDontSee('Fan 01');
    }
}
