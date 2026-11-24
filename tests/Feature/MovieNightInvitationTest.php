<?php

namespace Tests\Feature;

use App\Events\MemberInvitedToMovieNight;
use App\Events\MovieNightResponseChanged;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\MovieNightCandidate;
use App\Models\User;
use App\Services\MovieNightService;
use App\Support\MovieNightStatus;
use App\Support\ParticipantResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MovieNightInvitationTest extends TestCase
{
    use RefreshDatabase;

    private function night(User $host, array $attributes = []): MovieNight
    {
        $night = MovieNight::factory()->for($host, 'host')->create($attributes);
        $night->participants()->create([
            'user_id' => $host->id, 'response' => ParticipantResponse::ACCEPTED,
        ]);

        return $night;
    }

    public function test_host_invites_followers_and_following_and_skips_duplicates(): void
    {
        Event::fake([MemberInvitedToMovieNight::class]);
        $host = User::factory()->create();
        $following = User::factory()->create();
        $follower = User::factory()->create();
        $night = $this->night($host);
        $host->following()->attach($following);
        $host->followers()->attach($follower);

        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
            'user_ids' => [$following->id, $follower->id],
        ])->assertRedirect(route('movie-nights.show', $night))
            ->assertSessionHas('status', '2 members invited.');

        foreach ([$following, $follower] as $member) {
            $this->assertDatabaseHas('movie_night_participants', [
                'movie_night_id' => $night->id, 'user_id' => $member->id,
                'invited_by' => $host->id, 'response' => ParticipantResponse::PENDING,
            ]);
        }

        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
            'user_ids' => [$following->id],
        ])->assertSessionHas('status', '0 members invited.');
        $this->assertSame(3, $night->participants()->count());
        Event::assertDispatchedTimes(MemberInvitedToMovieNight::class, 2);
    }

    public function test_invalid_or_blocked_member_refuses_the_whole_invitation(): void
    {
        $host = User::factory()->create();
        $good = User::factory()->create();
        $blocked = User::factory()->create(['is_blocked' => true]);
        $stranger = User::factory()->create();
        $night = $this->night($host);
        $host->following()->attach([$good->id, $blocked->id]);

        foreach ([$stranger->id, $blocked->id, $host->id] as $invalid) {
            $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
                'user_ids' => [$good->id, $invalid],
            ])->assertSessionHasErrors('user_ids');
        }

        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
            'user_ids' => [$good->id, $good->id],
        ])->assertSessionHasErrors('user_ids.1');
        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
            'user_ids' => [],
        ])->assertSessionHasErrors('user_ids');
        $this->assertSame(1, $night->participants()->count());
    }

    public function test_invitee_changes_answer_and_only_invitees_may_respond(): void
    {
        Event::fake([MovieNightResponseChanged::class]);
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->night($host);
        $guestRow = $night->participants()->create(['user_id' => $guest->id, 'response' => 'pending']);

        $this->actingAs($guest)->post(route('movie-nights.respond', $night), [
            'response' => 'accepted',
        ])->assertSessionHas('status', 'You are going.');
        $this->assertSame('accepted', $guestRow->fresh()->response);
        $this->assertNotNull($guestRow->fresh()->responded_at);

        $this->actingAs($guest)->post(route('movie-nights.respond', $night), [
            'response' => 'declined',
        ])->assertSessionHasNoErrors();
        $this->assertSame('declined', $guestRow->fresh()->response);
        Event::assertDispatchedTimes(MovieNightResponseChanged::class, 2);
        $this->actingAs($guest)->post(route('movie-nights.respond', $night), [
            'response' => 'pending',
        ])->assertSessionHasErrors('response');
        $this->actingAs($host)->post(route('movie-nights.respond', $night), [
            'response' => 'maybe',
        ])->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('movie-nights.respond', $night), [
            'response' => 'maybe',
        ])->assertForbidden();
    }

    public function test_removal_is_scoped_and_cascades_the_vote(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host);
        $otherNight = $this->night($host);
        $guest = User::factory()->create();
        $participant = $night->participants()->create(['user_id' => $guest->id]);
        $otherParticipant = $otherNight->participants()->create(['user_id' => User::factory()->create()->id]);
        $movie = Movie::factory()->create();
        $candidate = MovieNightCandidate::factory()->create([
            'movie_night_id' => $night->id, 'movie_id' => $movie->id,
        ]);
        $participant->vote()->create(['movie_night_candidate_id' => $candidate->id]);

        $this->actingAs($host)->delete(route('movie-nights.invitations.destroy', [
            $night, $otherParticipant,
        ]))->assertNotFound();
        $this->actingAs($host)->delete(route('movie-nights.invitations.destroy', [
            $night, $night->participants()->where('user_id', $host->id)->firstOrFail(),
        ]))->assertForbidden();
        $this->actingAs($guest)->delete(route('movie-nights.invitations.destroy', [
            $night, $participant,
        ]))->assertForbidden();
        $this->actingAs($host)->delete(route('movie-nights.invitations.destroy', [
            $night, $participant,
        ]))->assertRedirect(route('movie-nights.show', $night));
        $this->assertDatabaseMissing('movie_night_participants', ['id' => $participant->id]);
        $this->assertDatabaseMissing('movie_night_votes', ['movie_night_participant_id' => $participant->id]);
    }

    public function test_closed_nights_refuse_changes_but_still_show_participants(): void
    {
        $host = User::factory()->create();
        $member = User::factory()->create();
        $host->following()->attach($member);

        foreach ([
            ['status' => MovieNightStatus::CANCELLED],
            ['status' => MovieNightStatus::CONFIRMED],
            ['starts_at' => now()->subHour()],
        ] as $attributes) {
            $night = $this->night($host, $attributes);
            $participant = $night->participants()->create(['user_id' => $member->id]);
            $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), [
                'user_ids' => [$member->id],
            ])->assertSessionHasErrors('night');
            $this->actingAs($member)->post(route('movie-nights.respond', $night), [
                'response' => 'maybe',
            ])->assertSessionHasErrors('night');
            $this->actingAs($host)->delete(route('movie-nights.invitations.destroy', [$night, $participant]))
                ->assertSessionHasErrors('night');
            $this->actingAs($host)->get(route('movie-nights.show', $night))
                ->assertOk()->assertDontSee('Invite selected');
            $this->assertSame(ParticipantResponse::PENDING, $participant->fresh()->response);
        }
    }

    public function test_search_and_response_controls_only_show_eligible_members(): void
    {
        $host = User::factory()->create();
        $friend = User::factory()->create(['name' => 'Alice']);
        $other = User::factory()->create(['name' => 'Bob']);
        $host->following()->attach([$friend->id, $other->id]);
        $night = $this->night($host);

        $this->assertSame(['Alice', 'Bob'], app(MovieNightService::class)
            ->eligibleInvitees($night, $host)->pluck('name')->all());
        $this->actingAs($host)->get(route('movie-nights.show', ['night' => $night, 'invite_q' => 'Ali']))
            ->assertOk()->assertSee('Alice')->assertDontSee('Bob')
            ->assertSee('Going (1)')->assertSee('Invited, no answer (0)');
        $this->actingAs($host)->get(route('movie-nights.show', ['night' => $night, 'invite_q' => str_repeat('a', 51)]))
            ->assertSessionHasErrors('invite_q');
        $night->participants()->create(['user_id' => $friend->id]);
        $this->actingAs($friend)->get(route('movie-nights.show', $night))
            ->assertOk()->assertSee('aria-pressed="false"', false)->assertSee('Your answer');
        $this->assertSame(['Bob'], app(MovieNightService::class)
            ->eligibleInvitees($night, $host)->pluck('name')->all());
    }
}
