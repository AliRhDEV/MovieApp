<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use App\Notifications\NewFollowerNotification;
use App\Notifications\ReviewLikedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function reviewBy(User $author, string $movieTitle = 'Inception'): Review
    {
        $movie = Movie::factory()->create(['title' => $movieTitle, 'tmdb_id' => 27205]);

        return Review::factory()->for($author, 'user')->for($movie, 'movie')->create();
    }

    // ---------- Guests ----------

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->post(route('notifications.readAll'))->assertRedirect(route('login'));
    }

    // ---------- New follower ----------

    public function test_following_someone_notifies_them(): void
    {
        $follower = User::factory()->create(['name' => 'Ali Rahal']);
        $followed = User::factory()->create();

        $this->actingAs($follower)->post(route('users.follow', $followed));

        $this->assertSame(1, $followed->notifications()->count());
        $this->assertSame(0, $follower->notifications()->count());

        $notification = $followed->notifications()->first();
        $this->assertSame(NewFollowerNotification::class, $notification->type);
        $this->assertSame('Ali Rahal', $notification->data['actor_name']);
    }

    public function test_following_twice_sends_only_one_notification(): void
    {
        $follower = User::factory()->create();
        $followed = User::factory()->create();

        $this->actingAs($follower)->post(route('users.follow', $followed));
        $this->actingAs($follower)->post(route('users.follow', $followed));

        $this->assertSame(1, $followed->notifications()->count());
    }

    public function test_trying_to_follow_yourself_sends_nothing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('users.follow', $user));

        $this->assertSame(0, $user->notifications()->count());
    }

    // ---------- Review liked ----------

    public function test_liking_a_review_notifies_its_author(): void
    {
        $author = User::factory()->create();
        $liker = User::factory()->create(['name' => 'Hussein Hejazi']);
        $review = $this->reviewBy($author, 'Inception');

        $this->actingAs($liker)->post(route('reviews.like', $review));

        $this->assertSame(1, $author->notifications()->count());
        $notification = $author->notifications()->first();
        $this->assertSame(ReviewLikedNotification::class, $notification->type);
        $this->assertSame('Hussein Hejazi', $notification->data['actor_name']);
        $this->assertSame('Inception', $notification->data['movie_title']);
        $this->assertSame(0, $liker->notifications()->count());
    }

    public function test_liking_twice_or_unliking_does_not_send_more_notifications(): void
    {
        $author = User::factory()->create();
        $liker = User::factory()->create();
        $review = $this->reviewBy($author);

        $this->actingAs($liker)->post(route('reviews.like', $review));
        $this->actingAs($liker)->post(route('reviews.like', $review));
        $this->actingAs($liker)->delete(route('reviews.unlike', $review));

        $this->assertSame(1, $author->notifications()->count());
    }

    public function test_liking_your_own_review_is_refused_and_sends_nothing(): void
    {
        $author = User::factory()->create();
        $review = $this->reviewBy($author);

        $this->actingAs($author)->post(route('reviews.like', $review))->assertForbidden();

        $this->assertSame(0, $author->notifications()->count());
    }

    // ---------- Page and bell ----------

    public function test_each_user_sees_only_their_own_notifications(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $me->notify(new NewFollowerNotification(User::factory()->create(['name' => 'Follows Me'])));
        $other->notify(new NewFollowerNotification(User::factory()->create(['name' => 'Follows Other'])));

        $this->actingAs($me)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Follows Me')
            ->assertSee('followed you.')
            ->assertDontSee('Follows Other');
    }

    public function test_review_liked_notification_links_to_the_movie(): void
    {
        $author = User::factory()->create();
        $review = $this->reviewBy($author, 'Inception');
        $author->notify(new ReviewLikedNotification(User::factory()->create(['name' => 'Fan']), $review));

        $this->actingAs($author)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Fan')
            ->assertSee('liked your review of')
            ->assertSee(route('movies.show', ['id' => 27205]), false);
    }

    public function test_bell_shows_the_unread_count(): void
    {
        $me = User::factory()->create();
        $me->notify(new NewFollowerNotification(User::factory()->create()));
        $me->notify(new NewFollowerNotification(User::factory()->create()));

        $this->actingAs($me)->get(route('lists.index'))
            ->assertOk()
            ->assertSee('data-feature="notification-bell"', false)
            ->assertSee('data-unread-count="2"', false)
            ->assertSee('Notifications, 2 unread');
    }

    public function test_mark_all_as_read_drops_the_unread_count_to_zero(): void
    {
        $me = User::factory()->create();
        $me->notify(new NewFollowerNotification(User::factory()->create()));
        $me->notify(new NewFollowerNotification(User::factory()->create()));

        $this->actingAs($me)->post(route('notifications.readAll'))
            ->assertRedirect(route('notifications.index'));

        $this->assertSame(0, $me->unreadNotifications()->count());
        $this->assertSame(2, $me->notifications()->count());

        $this->actingAs($me)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('0 unread')
            ->assertSee('Notifications, 0 unread')
            ->assertDontSee('data-unread-count', false)
            ->assertDontSee('Mark all as read');
    }

    public function test_mark_all_as_read_does_not_touch_other_users(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $me->notify(new NewFollowerNotification(User::factory()->create()));
        $other->notify(new NewFollowerNotification(User::factory()->create()));

        $this->actingAs($me)->post(route('notifications.readAll'));

        $this->assertSame(0, $me->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_a_notification_with_only_a_message_shows_that_message(): void
    {
        $me = User::factory()->create();
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'demo.follow',
            'notifiable_type' => $me->getMorphClass(),
            'notifiable_id' => $me->id,
            'data' => json_encode(['message' => 'Someone followed your profile.']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($me)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Someone followed your profile.')
            ->assertDontSee('You have a new notification.');
    }

    public function test_empty_page_is_friendly(): void
    {
        $this->actingAs(User::factory()->create())->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('No notifications yet.');
    }

    public function test_names_are_escaped(): void
    {
        $me = User::factory()->create();
        $me->notify(new NewFollowerNotification(User::factory()->create(['name' => '<b>Bold</b>'])));

        $this->actingAs($me)->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('<b>Bold</b>', false);
    }
}
