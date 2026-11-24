<?php

namespace Tests\Feature;

use App\Events\MovieNightConfirmed;
use App\Events\MovieNightVotingOpened;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\MovieNightCandidate;
use App\Models\User;
use App\Support\MovieNightStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MovieNightVotingTest extends TestCase
{
    use RefreshDatabase;

    private function night(User $host): MovieNight
    {
        $night = MovieNight::factory()->for($host, 'host')->create();
        $night->participants()->create(['user_id' => $host->id, 'response' => 'accepted']);

        return $night;
    }

    private function candidate(MovieNight $night, User $user): MovieNightCandidate
    {
        return $night->candidates()->create([
            'movie_id' => Movie::factory()->create()->id,
            'proposed_by' => $user->id,
        ]);
    }

    public function test_proposals_require_eligible_participants_and_obey_limits_and_scope(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $pending = User::factory()->create();
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $guest->id, 'response' => 'maybe']);
        $night->participants()->create(['user_id' => $pending->id, 'response' => 'pending']);
        $movies = Movie::factory()->count(3)->create();

        $this->actingAs($pending)->post(route('movie-nights.candidates.store', $night), [
            'tmdb_id' => $movies[0]->tmdb_id,
        ])->assertForbidden();
        foreach ($movies as $index => $movie) {
            $response = $this->actingAs($guest)->post(route('movie-nights.candidates.store', $night), [
                'tmdb_id' => $movie->tmdb_id,
            ]);
            $index === 2 ? $response->assertSessionHasErrors('tmdb_id') : $response->assertSessionHasNoErrors();
        }
        $this->actingAs($guest)->post(route('movie-nights.candidates.store', $night), [
            'tmdb_id' => $movies[0]->tmdb_id,
        ])->assertSessionHasErrors('tmdb_id');
        $this->assertSame(2, $night->candidates()->count());
        $this->actingAs($host)->delete(route('movie-nights.candidates.destroy', [$night, $night->candidates->first()]))
            ->assertRedirect(route('movie-nights.show', $night));
        $this->assertSame(1, $night->candidates()->count());
    }

    public function test_host_opens_voting_and_votes_can_change_and_be_removed(): void
    {
        Event::fake([MovieNightVotingOpened::class]);
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $guest->id, 'response' => 'accepted']);
        $first = $this->candidate($night, $host);
        $this->actingAs($host)->post(route('movie-nights.voting.open', $night))
            ->assertSessionHasErrors('night');
        $second = $this->candidate($night, $host);
        $this->actingAs($guest)->post(route('movie-nights.voting.open', $night))->assertForbidden();
        $this->actingAs($host)->post(route('movie-nights.voting.open', $night), [
            'voting_closes_at' => now()->addHour()->format('Y-m-d H:i:s'),
        ])->assertSessionHas('status', 'Voting is open.');
        $this->assertSame(MovieNightStatus::VOTING, $night->fresh()->status);
        Event::assertDispatchedTimes(MovieNightVotingOpened::class, 1);

        foreach ([$first, $second] as $candidate) {
            $this->actingAs($guest)->post(route('movie-nights.votes.store', $night), [
                'candidate_id' => $candidate->id,
            ])->assertSessionHasNoErrors();
        }
        $participant = $night->participants()->where('user_id', $guest->id)->firstOrFail();
        $this->assertSame(1, $participant->vote()->count());
        $this->assertSame($second->id, $participant->vote->movie_night_candidate_id);
        $this->actingAs($guest)->delete(route('movie-nights.votes.destroy', $night))
            ->assertRedirect(route('movie-nights.show', $night));
        $this->assertSame(0, $participant->vote()->count());
    }

    public function test_closed_voting_and_candidates_from_other_nights_are_rejected(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $guest->id, 'response' => 'accepted']);
        $this->candidate($night, $host);
        $other = $this->candidate($this->night($host), $host);
        $night->update(['status' => MovieNightStatus::VOTING, 'voting_closes_at' => now()->subMinute()]);

        $this->actingAs($guest)->post(route('movie-nights.votes.store', $night), [
            'candidate_id' => $other->id,
        ])->assertSessionHasErrors('candidate_id');
        $this->actingAs($guest)->post(route('movie-nights.votes.store', $night), [
            'candidate_id' => $night->candidates->first()->id,
        ])->assertSessionHasErrors('night');
        $this->actingAs($guest)->delete(route('movie-nights.votes.destroy', $night))
            ->assertSessionHasErrors('night');
    }

    public function test_close_chooses_unique_winner_and_fires_event(): void
    {
        Event::fake([MovieNightConfirmed::class]);
        $host = User::factory()->create();
        $night = $this->night($host);
        $first = $this->candidate($night, $host);
        $this->candidate($night, $host);
        $night->update(['status' => MovieNightStatus::VOTING]);
        $hostRow = $night->participants()->where('user_id', $host->id)->firstOrFail();
        $hostRow->vote()->create(['movie_night_candidate_id' => $first->id]);

        $this->actingAs($host)->post(route('movie-nights.voting.close', $night))
            ->assertSessionHas('status', "We are watching {$first->movie->title}.");
        $this->assertSame(MovieNightStatus::CONFIRMED, $night->fresh()->status);
        $this->assertSame($first->movie_id, $night->fresh()->selected_movie_id);
        Event::assertDispatchedTimes(MovieNightConfirmed::class, 1);
        $this->actingAs($host)->post(route('movie-nights.candidates.store', $night), [
            'tmdb_id' => Movie::factory()->create()->tmdb_id,
        ])->assertSessionHasErrors('night');
    }

    public function test_ties_and_zero_votes_require_a_choice_from_the_tied_candidates(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $guest->id, 'response' => 'accepted']);
        $first = $this->candidate($night, $host);
        $second = $this->candidate($night, $guest);
        $third = $this->candidate($night, $host);
        $night->update(['status' => MovieNightStatus::VOTING]);
        $this->actingAs($host)->post(route('movie-nights.voting.close', $night))
            ->assertSessionHasErrors('winner_candidate_id');
        $hostRow = $night->participants()->where('user_id', $host->id)->firstOrFail();
        $guestRow = $night->participants()->where('user_id', $guest->id)->firstOrFail();
        $hostRow->vote()->create(['movie_night_candidate_id' => $first->id]);
        $guestRow->vote()->create(['movie_night_candidate_id' => $second->id]);
        $this->actingAs($host)->post(route('movie-nights.voting.close', $night), [
            'winner_candidate_id' => $third->id,
        ])->assertSessionHasErrors('winner_candidate_id');
        $this->actingAs($host)->post(route('movie-nights.voting.close', $night), [
            'winner_candidate_id' => $second->id,
        ])->assertRedirect(route('movie-nights.show', $night));
        $this->assertSame($second->movie_id, $night->fresh()->selected_movie_id);
    }

    public function test_deleting_selected_movie_reopens_voting_and_cascades_candidates(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host);
        $candidate = $this->candidate($night, $host);
        $night->update(['status' => MovieNightStatus::CONFIRMED, 'selected_movie_id' => $candidate->movie_id]);
        $candidate->movie->delete();
        $this->assertSame(MovieNightStatus::VOTING, $night->fresh()->status);
        $this->assertNull($night->fresh()->selected_movie_id);
        $this->assertDatabaseMissing('movie_night_candidates', ['id' => $candidate->id]);
    }

    public function test_movie_search_is_faked_and_shows_proposal_results(): void
    {
        config()->set('services.tmdb.token', 'test-token');
        Http::fake(['*search/movie*' => Http::response([
            'results' => [['id' => 27205, 'title' => 'Inception', 'poster_path' => null]],
        ])]);
        $host = User::factory()->create();
        $night = $this->night($host);
        $this->actingAs($host)->get(route('movie-nights.show', ['night' => $night, 'movie_q' => 'Inception']))
            ->assertOk()->assertSee('Propose Inception');
        Http::assertSentCount(1);
    }
}
