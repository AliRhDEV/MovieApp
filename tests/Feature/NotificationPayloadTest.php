<?php

namespace Tests\Feature;

use App\Events\MemberInvitedToMovieNight;
use App\Listeners\SendMovieNightInvitationNotification;
use App\Models\MovieList;
use App\Models\MovieNight;
use App\Models\MovieNightParticipant;
use App\Models\User;
use App\Notifications\ListCollaborationInvited;
use App\Notifications\MovieNightCancelledNotification;
use App\Notifications\MovieNightInvited;
use App\Notifications\MovieNightResponse;
use App\Notifications\MovieNightVotingOpened;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * S4-14 FR-3: what the bell stores for the movie-night and shared-list notifications.
 * The feature tests fake notifications, so the stored payloads themselves were never built.
 */
class NotificationPayloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_movie_night_response_payload(): void
    {
        $night = MovieNight::factory()->create(['title' => 'Friday classics']);
        $guest = User::factory()->create(['name' => 'Sara Haddad']);
        $participant = MovieNightParticipant::factory()->create([
            'movie_night_id' => $night->id,
            'user_id' => $guest->id,
            'response' => 'going',
        ]);

        $notification = new MovieNightResponse($participant);

        $this->assertSame(['database'], $notification->via($night->host));
        $this->assertSame([
            'kind' => 'movie_night_response',
            'actor_id' => $guest->id,
            'actor_name' => 'Sara Haddad',
            'night_id' => $night->id,
            'night_title' => 'Friday classics',
            'response' => 'going',
            'url' => '/movie-nights/'.$night->id,
        ], $notification->toArray($night->host));
    }

    public function test_movie_night_response_without_a_responder_account(): void
    {
        $participant = MovieNightParticipant::factory()->create(['response' => 'declined']);
        $participant->setRelation('user', null);

        $payload = (new MovieNightResponse($participant))->toArray($participant->movieNight->host);

        $this->assertNull($payload['actor_id']);
        $this->assertNull($payload['actor_name']);
        $this->assertSame('declined', $payload['response']);
    }

    public function test_list_collaboration_invited_payload(): void
    {
        $owner = User::factory()->create(['name' => 'Omar Khalil']);
        $list = MovieList::factory()->create(['user_id' => $owner->id, 'title' => 'Best of 2026']);
        $editor = User::factory()->create();

        $notification = new ListCollaborationInvited($list);

        $this->assertSame(['database'], $notification->via($editor));
        $this->assertSame([
            'kind' => 'list_collaboration_invited',
            'actor_id' => $owner->id,
            'actor_name' => 'Omar Khalil',
            'list_id' => $list->id,
            'list_title' => 'Best of 2026',
            'url' => '/lists/'.$list->id,
        ], $notification->toArray($editor));
    }

    public function test_movie_night_voting_opened_payload_links_to_the_vote(): void
    {
        $night = MovieNight::factory()->voting()->create([
            'title' => 'Horror night',
            'voting_closes_at' => '2026-12-03 20:00:00',
        ]);
        $guest = User::factory()->create();

        $notification = new MovieNightVotingOpened($night);
        $payload = $notification->toArray($guest);

        $this->assertSame(['database'], $notification->via($guest));
        $this->assertSame('movie_night_voting_opened', $payload['kind']);
        $this->assertSame($night->host_user_id, $payload['actor_id']);
        $this->assertSame($night->host->name, $payload['actor_name']);
        $this->assertSame('Horror night', $payload['night_title']);
        $this->assertStringStartsWith('2026-12-03T20:00:00', $payload['voting_closes_at']);
        $this->assertSame('/movie-nights/'.$night->id.'#vote', $payload['url']);
    }

    public function test_movie_night_voting_opened_without_a_closing_time(): void
    {
        $night = MovieNight::factory()->create(['voting_closes_at' => null]);

        $payload = (new MovieNightVotingOpened($night))->toArray(User::factory()->create());

        $this->assertNull($payload['voting_closes_at']);
    }

    public function test_movie_night_cancelled_payload(): void
    {
        $night = MovieNight::factory()->cancelled()->create(['title' => 'Comedy night']);
        $host = $night->host;
        $guest = User::factory()->create();

        $notification = new MovieNightCancelledNotification($night, $host);

        $this->assertSame(['database'], $notification->via($guest));
        $this->assertSame([
            'kind' => 'movie_night_cancelled',
            'actor_id' => $host->id,
            'actor_name' => $host->name,
            'night_id' => $night->id,
            'night_title' => 'Comedy night',
            'url' => '/movie-nights/'.$night->id,
        ], $notification->toArray($guest));
    }

    public function test_invited_member_is_notified(): void
    {
        Notification::fake();
        $night = MovieNight::factory()->create();
        $participant = MovieNightParticipant::factory()->create([
            'movie_night_id' => $night->id,
            'invited_by' => $night->host_user_id,
        ]);

        (new SendMovieNightInvitationNotification)->handle(new MemberInvitedToMovieNight($participant));

        Notification::assertSentTo($participant->user, MovieNightInvited::class);
    }

    public function test_blocked_member_is_not_notified(): void
    {
        Notification::fake();
        $blocked = User::factory()->create(['is_blocked' => true]);
        $participant = MovieNightParticipant::factory()->create(['user_id' => $blocked->id]);

        (new SendMovieNightInvitationNotification)->handle(new MemberInvitedToMovieNight($participant));

        Notification::assertNothingSent();
    }

    public function test_member_who_added_themselves_is_not_notified(): void
    {
        Notification::fake();
        $host = User::factory()->create();
        $participant = MovieNightParticipant::factory()->create(['user_id' => $host->id, 'invited_by' => $host->id]);

        (new SendMovieNightInvitationNotification)->handle(new MemberInvitedToMovieNight($participant));

        Notification::assertNothingSent();
    }

    public function test_participant_without_an_account_is_skipped(): void
    {
        Notification::fake();
        $participant = MovieNightParticipant::factory()->create();
        $participant->setRelation('user', null);

        (new SendMovieNightInvitationNotification)->handle(new MemberInvitedToMovieNight($participant));

        Notification::assertNothingSent();
    }
}
