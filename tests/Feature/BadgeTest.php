<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieList;
use App\Models\MovieNight;
use App\Models\Review;
use App\Models\User;
use App\Models\WatchHistory;
use App\Services\BadgeService;
use Database\Seeders\BadgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BadgeTest extends TestCase
{
    use RefreshDatabase;

    private function hasBadge(User $user, string $key): bool
    {
        return $user->badges()->where('key', $key)->exists();
    }

    public function test_reviews_award_first_and_critic_once_and_keep_earned_badges(): void
    {
        $this->seed(BadgeSeeder::class);
        $user = User::factory()->create();
        $reviews = [];
        for ($i = 0; $i < 9; $i++) {
            $reviews[] = Review::factory()->for($user)->create();
        }
        $hidden = Review::factory()->for($user)->create(['is_hidden' => true]);
        $this->assertTrue($this->hasBadge($user, 'first_review'));
        $this->assertFalse($this->hasBadge($user, 'critic_10'));

        $reviews[] = Review::factory()->for($user)->create();
        $this->assertTrue($this->hasBadge($user, 'critic_10'));
        $this->assertSame(2, $user->notifications()->count());

        app(BadgeService::class)->evaluate($user, 'review');
        $this->assertSame(2, $user->notifications()->count());
        $this->assertSame(2, $user->badges()->count());

        $reviews[0]->delete();
        $hidden->delete();
        $this->assertTrue($this->hasBadge($user, 'critic_10'));
    }

    public function test_watched_badges_use_distinct_movies_and_genres(): void
    {
        $this->seed(BadgeSeeder::class);
        $user = User::factory()->create();
        $genres = Genre::factory()->count(8)->create();
        for ($i = 0; $i < 10; $i++) {
            $movie = Movie::factory()->create();
            $movie->genres()->attach($genres[$i % 8]);
            WatchHistory::factory()->for($user)->for($movie)->create();
        }
        $this->assertTrue($this->hasBadge($user, 'watcher_10'));
        $this->assertTrue($this->hasBadge($user, 'explorer'));

        WatchHistory::factory()->for($user)->for($movie)->create();
        $this->assertSame(10, app(BadgeService::class)->progress($user, 'watcher_10'));
        $this->assertSame(8, app(BadgeService::class)->progress($user, 'explorer'));
    }

    public function test_public_lists_followers_confirmed_night_and_messages(): void
    {
        $this->seed(BadgeSeeder::class);
        $user = User::factory()->create();
        $service = app(BadgeService::class);
        for ($i = 0; $i < 3; $i++) {
            $list = MovieList::factory()->for($user)->create(['is_public' => true]);
            $list->movies()->attach(Movie::factory()->count(5)->create()->modelKeys());
        }
        $service->evaluate($user, 'list');
        $this->assertTrue($this->hasBadge($user, 'curator'));

        for ($i = 0; $i < 4; $i++) {
            User::factory()->create()->following()->attach($user);
        }
        $this->actingAs(User::factory()->create())
            ->post(route('users.follow', $user))->assertRedirect();
        $this->assertTrue($this->hasBadge($user, 'popular_5'));
        $this->assertFalse($this->hasBadge($user, 'popular_25'));

        $night = MovieNight::factory()->for($user, 'host')->create();
        $night->update(['status' => 'confirmed']);
        $this->assertTrue($this->hasBadge($user, 'host'));

        $room = DiscussionRoom::factory()->create();
        DiscussionMessage::factory()->count(20)->for($user)->for($room, 'discussionRoom')->create();
        $this->assertTrue($this->hasBadge($user, 'talker'));
    }

    public function test_profile_visibility_locked_progress_and_blocked_accounts(): void
    {
        $this->seed(BadgeSeeder::class);
        $member = User::factory()->create();
        $viewer = User::factory()->create();
        Review::factory()->for($member)->create();

        $this->actingAs($viewer)->get(route('users.show', $member))
            ->assertOk()->assertSee('First review')->assertSee('View all badges');
        $this->get(route('users.badges', $member))->assertOk()
            ->assertSee('First review')->assertSee('Locked')->assertDontSee('1 / 10');
        $this->actingAs($member)->get(route('users.badges', $member))
            ->assertOk()->assertSee('1 / 10');

        $member->update(['show_activity' => false]);
        $this->actingAs($viewer)->get(route('users.show', $member))
            ->assertDontSee('View all badges');
        $this->get(route('users.badges', $member))->assertForbidden();

        $member->update(['show_activity' => true, 'is_profile_public' => false]);
        $this->get(route('users.badges', $member))->assertForbidden();

        $member->forceFill(['is_blocked' => true])->save();
        for ($i = 0; $i < 10; $i++) {
            Review::factory()->for($member)->create();
        }
        $this->assertFalse($this->hasBadge($member, 'critic_10'));
    }

    public function test_backfill_is_repeatable_and_sends_no_notifications(): void
    {
        $member = User::factory()->create();
        Review::factory()->for($member)->create();

        $this->artisan('badges:backfill')->assertExitCode(0);
        $this->artisan('badges:backfill')->assertExitCode(0);

        $this->assertSame(10, Badge::count());
        $this->assertSame(1, $member->badges()->count());
        $this->assertSame(0, $member->notifications()->count());
    }
}
