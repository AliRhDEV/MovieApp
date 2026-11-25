<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\User;
use App\Notifications\MovieNightCancelledNotification;
use App\Notifications\MovieNightConfirmedNotification;
use App\Notifications\MovieNightInvited;
use App\Notifications\MovieNightResponse;
use App\Notifications\MovieNightVotingOpened;
use App\Services\MovieNightService;
use App\Services\MovieNightVotingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** S3-18: notifications fired by the movie night events (FR-1..FR-5, FR-8, FR-9). */
class MovieNightNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function night(User $host): MovieNight
    {
        $night = MovieNight::factory()->for($host, 'host')->create();
        $night->participants()->create(['user_id' => $host->id, 'response' => 'accepted']);

        return $night;
    }

    private function follow(User $follower, User $following): void
    {
        $follower->following()->attach($following->id);
    }

    // ---------- FR-1 / AC-1 ----------

    public function test_inviting_a_member_notifies_only_them(): void
    {
        Notification::fake();
        $host = User::factory()->create(['name' => 'Demo User 01']);
        $guest = User::factory()->create(['name' => 'Demo User 02']);
        $this->follow($guest, $host);
        $night = $this->night($host);

        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
            'user_ids' => [$guest->id],
        ])->assertRedirect();

        Notification::assertSentTo($guest, MovieNightInvited::class);
        Notification::assertNotSentTo($host, MovieNightInvited::class);
    }

    public function test_a_blocked_member_cannot_even_be_invited_so_nothing_is_sent(): void
    {
        Notification::fake();
        $host = User::factory()->create();
        $blocked = User::factory()->create(['is_blocked' => true]);
        $this->follow($blocked, $host);
        $night = $this->night($host);

        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
            'user_ids' => [$blocked->id],
        ])->assertSessionHasErrors('user_ids');

        Notification::assertNothingSent();
    }

    // ---------- FR-2 / AC-2 ----------

    public function test_the_host_is_notified_once_for_an_accepted_response_but_not_for_a_later_maybe(): void
    {
        Notification::fake();
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $guest->id, 'response' => 'pending']);

        $this->actingAs($guest)->post(route('movie-nights.respond', $night), ['response' => 'accepted']);
        $this->actingAs($guest)->post(route('movie-nights.respond', $night), ['response' => 'maybe']);

        Notification::assertSentToTimes($host, MovieNightResponse::class, 1);
    }

    public function test_the_host_is_not_notified_about_their_own_response(): void
    {
        // The host can never actually call the respond route (MovieNightPolicy denies it);
        // this exercises the listener's own self-notify guard directly (FR-8).
        Notification::fake();
        $host = User::factory()->create();
        $night = $this->night($host);

        app(MovieNightService::class)->respond($night, $host, 'declined');

        Notification::assertNothingSent();
    }

    // ---------- FR-3 / FR-4 / AC-3 ----------

    public function test_voting_opened_and_confirmed_notify_accepted_and_maybe_participants_but_not_the_host(): void
    {
        Notification::fake();
        $host = User::factory()->create();
        $accepted = User::factory()->create();
        $maybe = User::factory()->create();
        $pending = User::factory()->create();
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $accepted->id, 'response' => 'accepted']);
        $night->participants()->create(['user_id' => $maybe->id, 'response' => 'maybe']);
        $night->participants()->create(['user_id' => $pending->id, 'response' => 'pending']);
        $winner = $night->candidates()->create(['movie_id' => Movie::factory()->create()->id, 'proposed_by' => $host->id]);
        $night->candidates()->create(['movie_id' => Movie::factory()->create()->id, 'proposed_by' => $host->id]);

        app(MovieNightVotingService::class)->open($night, null);

        Notification::assertSentTo($accepted, MovieNightVotingOpened::class);
        Notification::assertSentTo($maybe, MovieNightVotingOpened::class);
        Notification::assertNotSentTo($host, MovieNightVotingOpened::class);
        Notification::assertNotSentTo($pending, MovieNightVotingOpened::class);

        app(MovieNightVotingService::class)->close($night->fresh(), $winner->id);

        Notification::assertSentTo($accepted, MovieNightConfirmedNotification::class);
        Notification::assertSentTo($maybe, MovieNightConfirmedNotification::class);
        Notification::assertNotSentTo($host, MovieNightConfirmedNotification::class);
    }

    // ---------- FR-5 / AC-4 ----------

    public function test_cancelling_a_night_notifies_participants_but_not_the_host(): void
    {
        Notification::fake();
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $guest->id, 'response' => 'accepted']);

        $this->actingAs($host)->post(route('movie-nights.cancel', $night), ['confirm_cancel' => '1']);

        Notification::assertSentTo($guest, MovieNightCancelledNotification::class);
        Notification::assertNotSentTo($host, MovieNightCancelledNotification::class);
    }

    public function test_a_blocked_participant_is_not_notified_of_a_cancellation(): void
    {
        Notification::fake();
        $host = User::factory()->create();
        $blocked = User::factory()->create(['is_blocked' => true]);
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $blocked->id, 'response' => 'accepted']);

        app(MovieNightService::class)->cancel($night, $host);

        Notification::assertNotSentTo($blocked, MovieNightCancelledNotification::class);
    }

    // ---------- FR-9 / AC-7, AC-8 ----------

    public function test_opening_a_notification_marks_it_read_and_redirects_to_its_target(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->night($host);
        $participant = $night->participants()->create(['user_id' => $guest->id, 'response' => 'pending', 'invited_by' => $host->id]);
        $guest->notify(new MovieNightInvited($participant));
        $notification = $guest->notifications()->first();

        $this->actingAs($guest)->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('movie-nights.show', $night));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_someone_elses_notification_is_a_404(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $stranger = User::factory()->create();
        $night = $this->night($host);
        $participant = $night->participants()->create(['user_id' => $guest->id, 'response' => 'pending', 'invited_by' => $host->id]);
        $guest->notify(new MovieNightInvited($participant));
        $notification = $guest->notifications()->first();

        $this->actingAs($stranger)->get(route('notifications.open', $notification->id))->assertNotFound();
    }

    public function test_an_unknown_notification_id_is_a_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('notifications.open', (string) Str::uuid()))
            ->assertNotFound();
    }

    public function test_the_bell_and_inbox_show_the_invitation(): void
    {
        $host = User::factory()->create(['name' => 'Demo User 01']);
        $guest = User::factory()->create();
        $this->follow($guest, $host);
        $night = $this->night($host);

        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
            'user_ids' => [$guest->id],
        ]);

        $this->actingAs($guest)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Demo User 01 invited you to')
            ->assertSee('data-unread-count="1"', false);
    }
}
