<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    private function reviewBy(User $user, string $movieTitle, string $status = 'visible'): Review
    {
        return Review::factory()
            ->for($user, 'user')
            ->for(Movie::factory()->create(['title' => $movieTitle]), 'movie')
            ->create(['moderation_status' => $status]);
    }

    private function listBy(User $user, string $title, bool $public): MovieList
    {
        return MovieList::factory()->for($user, 'user')->create([
            'title' => $title,
            'is_public' => $public,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $user = User::factory()->create();

        $this->get(route('users.show', ['user' => $user->id]))
            ->assertRedirect(route('login'));
    }

    public function test_unknown_user_returns_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => 99999]))
            ->assertNotFound();
    }

    public function test_profile_shows_name_bio_and_follow_counts(): void
    {
        $profile = User::factory()->create(['name' => 'Sara Movie', 'bio' => 'I love thrillers.']);
        $fanOne = User::factory()->create();
        $fanTwo = User::factory()->create();
        $other = User::factory()->create();

        $fanOne->following()->attach($profile->id);
        $fanTwo->following()->attach($profile->id);
        $profile->following()->attach($other->id);

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('Sara Movie')
            ->assertSee('I love thrillers.')
            ->assertSeeInOrder(['2', 'followers', '1', 'following']);
    }

    public function test_profile_shows_only_visible_reviews(): void
    {
        $profile = User::factory()->create();

        $this->reviewBy($profile, 'Visible Film');
        $this->reviewBy($profile, 'Hidden Film', 'hidden');

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('Visible Film')
            ->assertDontSee('Hidden Film');
    }

    public function test_profile_shows_only_public_lists(): void
    {
        $profile = User::factory()->create();

        $this->listBy($profile, 'Public Picks', true);
        $this->listBy($profile, 'Secret Picks', false);

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('Public Picks')
            ->assertDontSee('Secret Picks');
    }

    public function test_private_profile_is_hidden_from_other_members(): void
    {
        $profile = User::factory()->create([
            'name' => 'Private Person',
            'bio' => 'Secret bio text',
            'is_profile_public' => false,
        ]);
        $this->reviewBy($profile, 'Private Review Film');

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('Private Person')
            ->assertSee('This profile is private')
            ->assertDontSee('Secret bio text')
            ->assertDontSee('Private Review Film');
    }

    public function test_owner_and_admin_can_see_a_private_profile(): void
    {
        $profile = User::factory()->create([
            'bio' => 'Secret bio text',
            'is_profile_public' => false,
        ]);
        $admin = User::factory()
            ->for(Role::firstOrCreate(['name' => 'admin']), 'role')
            ->create();

        $this->actingAs($profile)
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('Secret bio text')
            ->assertSee('This is how other members see your profile');

        $this->actingAs($admin)
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('Secret bio text');
    }

    public function test_hidden_activity_is_not_shown_to_other_members(): void
    {
        $profile = User::factory()->create([
            'bio' => 'Still visible bio',
            'show_activity' => false,
        ]);
        $this->reviewBy($profile, 'Quiet Film');
        $this->listBy($profile, 'Quiet List', true);

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertOk()
            ->assertSee('Still visible bio')
            ->assertSee('keeps their activity private')
            ->assertDontSee('Quiet Film')
            ->assertDontSee('Quiet List');

        $this->actingAs($profile)
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertSee('Quiet Film')
            ->assertSee('Quiet List');
    }

    public function test_user_text_is_escaped(): void
    {
        $profile = User::factory()->create(['bio' => '<script>alert(1)</script>']);

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', ['user' => $profile->id]))
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_nav_links_to_my_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('watchlist.index'))
            ->assertSee(route('users.show', ['user' => $user->id]), false);
    }
}