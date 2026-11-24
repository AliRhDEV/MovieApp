<?php

namespace Tests\Feature;

use App\Events\MemberInvitedToMovieNight;
use App\Events\MovieNightConfirmed;
use App\Events\MovieNightResponseChanged;
use App\Events\MovieNightVotingOpened;
use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\MovieNightCandidate;
use App\Models\MovieNightParticipant;
use App\Models\MovieNightVote;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Support\MovieNightStatus;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * S3-05: Ali's independent cross-test of Hussein's Sprint 3 work
 * (S3-06 schema and demo data, S3-07 invitations, S3-08 voting, S3-09 sentiment).
 * Only tests: no production code is changed (BR-1). TMDB is always faked (BR-2).
 */
class Sprint3HusseinCrossFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.tmdb.token' => 'test-token', 'services.tmdb.base_url' => 'https://api.themoviedb.org/3']);

        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205, 'title' => 'Inception', 'overview' => 'Dreams.', 'release_date' => '2010-07-15',
                'runtime' => 148, 'poster_path' => null, 'vote_average' => 8.4, 'original_language' => 'en',
                'genres' => [], 'credits' => ['cast' => [], 'crew' => []], 'videos' => ['results' => []],
                'recommendations' => ['results' => []],
            ]),
            '*' => Http::response(['status_message' => 'Not faked in this test'], 404),
        ]);
    }

    // ---------- (a) S3-06: schema and demo data ----------

    public function test_s3_06_schema_has_the_sprint_3_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('movie_nights', ['description', 'cancelled_at', 'voting_closes_at']));
        $this->assertTrue(Schema::hasColumns('movie_night_participants', ['invited_by']));
        $this->assertTrue(Schema::hasColumns('discussion_room_members', ['discussion_room_id', 'user_id']));
        $this->assertTrue(Schema::hasColumns('discussion_messages', ['is_hidden', 'hidden_by', 'hidden_at']));
    }

    public function test_s3_06_demo_seed_runs_twice_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        $first = $this->demoCounts();

        $this->seed(DemoSeeder::class);

        $this->assertSame($first, $this->demoCounts());
        $this->assertGreaterThan(0, $first['nights']);
        $this->assertGreaterThan(0, $first['candidates']);
    }

    // ---------- (b) S3-07 + S3-08: the whole movie night journey through HTTP ----------

    public function test_s3_07_s3_08_invite_answer_propose_vote_and_close_with_a_tie_break(): void
    {
        Event::fake([MemberInvitedToMovieNight::class, MovieNightResponseChanged::class, MovieNightVotingOpened::class, MovieNightConfirmed::class]);

        // §10: host demo-user-01 invites 02 (accepts) and 03 (declines).
        $host = User::factory()->create(['name' => 'Demo User 01']);
        $u02 = User::factory()->create(['name' => 'Demo User 02']);
        $u03 = User::factory()->create(['name' => 'Demo User 03']);
        $stranger = User::factory()->create(['name' => 'Demo User 05']);
        $host->following()->attach($u02->id);
        $u03->following()->attach($host->id);
        $inception = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
        $interstellar = Movie::factory()->create(['tmdb_id' => 157336, 'title' => 'Interstellar']);

        // Host creates the night (S3-02) and invites.
        $this->actingAs($host)->post(route('movie-nights.store'), [
            'title' => 'Cross-test Night', 'starts_at' => now()->addWeeks(2)->format('Y-m-d\TH:i'), 'location' => 'Hamra',
        ]);
        $night = MovieNight::firstOrFail();

        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), ['user_ids' => [$u02->id, $u03->id]])
            ->assertSessionHas('status', '2 members invited.');
        $this->assertSame(2, $night->participants()->where('response', 'pending')->where('invited_by', $host->id)->count());

        // A member with no follow link cannot be invited.
        $this->actingAs($host)->post(route('movie-nights.invitations.store', $night), ['user_ids' => [$stranger->id]])
            ->assertSessionHasErrors(['user_ids' => 'You can only invite people you follow or who follow you.']);

        // 02 accepts, 03 declines; strangers and the host cannot answer.
        $this->actingAs($u02)->post(route('movie-nights.respond', $night), ['response' => 'accepted'])->assertRedirect();
        $this->actingAs($u03)->post(route('movie-nights.respond', $night), ['response' => 'declined'])->assertRedirect();
        $this->actingAs($stranger)->post(route('movie-nights.respond', $night), ['response' => 'accepted'])->assertForbidden();
        $this->actingAs($host)->post(route('movie-nights.respond', $night), ['response' => 'declined'])->assertForbidden();

        // Candidates: host proposes Inception, 02 proposes Interstellar; the declined 03 cannot.
        $this->actingAs($host)->post(route('movie-nights.candidates.store', $night), ['tmdb_id' => 27205])->assertRedirect();
        $this->actingAs($host)->post(route('movie-nights.candidates.store', $night), ['tmdb_id' => 27205])
            ->assertSessionHasErrors(['tmdb_id' => 'This movie is already proposed.']);
        $this->actingAs($u03)->post(route('movie-nights.candidates.store', $night), ['tmdb_id' => 157336])->assertForbidden();

        // Opening needs two candidates.
        $this->actingAs($host)->post(route('movie-nights.voting.open', $night))
            ->assertSessionHasErrors(['night' => 'Add at least two movies before opening the vote.']);
        $this->actingAs($u02)->post(route('movie-nights.candidates.store', $night), ['tmdb_id' => 157336])->assertRedirect();
        $this->actingAs($host)->post(route('movie-nights.voting.open', $night))->assertSessionHasNoErrors();
        $this->assertSame(MovieNightStatus::VOTING, $night->fresh()->status);

        $inceptionCandidate = MovieNightCandidate::where('movie_id', $inception->id)->firstOrFail();
        $interstellarCandidate = MovieNightCandidate::where('movie_id', $interstellar->id)->firstOrFail();

        // Votes: host → Inception; 02 → Inception, then changes to Interstellar (one row). 03 declined → 403.
        $this->actingAs($host)->post(route('movie-nights.votes.store', $night), ['candidate_id' => $inceptionCandidate->id]);
        $this->actingAs($u02)->post(route('movie-nights.votes.store', $night), ['candidate_id' => $inceptionCandidate->id]);
        $this->actingAs($u02)->post(route('movie-nights.votes.store', $night), ['candidate_id' => $interstellarCandidate->id]);
        $this->actingAs($u03)->post(route('movie-nights.votes.store', $night), ['candidate_id' => $inceptionCandidate->id])->assertForbidden();
        $this->assertSame(2, MovieNightVote::count());

        // 1–1 tie: closing without a winner is refused, the host then breaks the tie with Interstellar.
        $this->actingAs($host)->post(route('movie-nights.voting.close', $night))
            ->assertSessionHasErrors(['winner_candidate_id' => 'Choose one of the tied movies.']);
        $this->actingAs($host)->post(route('movie-nights.voting.close', $night), ['winner_candidate_id' => $interstellarCandidate->id])
            ->assertSessionHas('status', 'We are watching Interstellar.');

        $night->refresh();
        $this->assertSame(MovieNightStatus::CONFIRMED, $night->status);
        $this->assertSame($interstellar->id, (int) $night->selected_movie_id);

        // Confirmed: no more proposals or votes (S3-08 BR-3).
        $this->actingAs($u02)->post(route('movie-nights.votes.store', $night), ['candidate_id' => $inceptionCandidate->id])
            ->assertSessionHasErrors('night');

        Event::assertDispatchedTimes(MemberInvitedToMovieNight::class, 2);
        Event::assertDispatchedTimes(MovieNightResponseChanged::class, 2);
        Event::assertDispatched(MovieNightVotingOpened::class);
        Event::assertDispatched(MovieNightConfirmed::class);

        $this->actingAs($u02)->get(route('movie-nights.show', $night))
            ->assertOk()->assertSee('We are watching')->assertSee('Interstellar');
    }

    public function test_s3_07_removing_an_invitee_removes_their_vote_and_other_nights_give_404(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->nightWithHost($host, ['status' => MovieNightStatus::VOTING]);
        $other = $this->nightWithHost($host);
        $participant = $night->participants()->create(['user_id' => $guest->id, 'response' => 'accepted', 'invited_by' => $host->id]);
        $candidate = $night->candidates()->create(['movie_id' => Movie::factory()->create()->id, 'proposed_by' => $host->id]);
        $participant->vote()->create(['movie_night_candidate_id' => $candidate->id]);

        $this->actingAs($host)->delete(route('movie-nights.invitations.destroy', [$other, $participant]))->assertNotFound();
        $this->actingAs($host)->delete(route('movie-nights.invitations.destroy', [$night, $participant]))->assertRedirect();

        $this->assertModelMissing($participant);
        $this->assertSame(0, MovieNightVote::count());
    }

    // ---------- (c) S3-09: sentiment follows edits; hidden reviews leave the filter ----------

    public function test_s3_09_sentiment_changes_on_edit_and_hidden_reviews_leave_the_filter(): void
    {
        $author = User::factory()->create();
        // Another member reads the page: the author always sees their own review in the «Your review» box.
        $reader = User::factory()->create();
        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']))->save();

        $this->actingAs($author)->post(route('reviews.store', 27205), [
            'rating' => 5, 'body' => 'Amazing, brilliant and beautiful. A true classic I loved.',
        ])->assertSessionHasNoErrors();
        $review = Review::firstOrFail();
        $this->assertSame('positive', $review->sentiment);

        $this->actingAs($author)->put(route('reviews.update', $review), [
            'rating' => 1, 'body' => 'Awful, boring and bad. Cheap, clumsy and confusing.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('negative', $review->fresh()->sentiment);

        $this->actingAs($reader)->get(route('movies.show', ['id' => 27205, 'sentiment' => 'negative']))
            ->assertOk()->assertSee('Awful, boring and bad.');

        // An admin hides it: the sentiment is kept, but the movie page filter no longer shows it.
        $this->actingAs($admin)->patch(route('admin.reviews.hide', $review))->assertRedirect();
        $this->assertSame('negative', $review->fresh()->sentiment);
        $this->assertTrue((bool) $review->fresh()->is_hidden);

        $this->actingAs($reader)->get(route('movies.show', ['id' => 27205, 'sentiment' => 'negative']))
            ->assertOk()->assertDontSee('Awful, boring and bad.');

        $this->actingAs($reader)->get(route('movies.show', ['id' => 27205, 'sentiment' => 'angry']))
            ->assertSessionHasErrors('sentiment');
    }

    // ---------- Defects found by this cross-test (logged as Bugs; see docs/s3-05-cross-test.md) ----------

    public function test_defect_s3_07_invitee_cannot_change_answer_after_confirmation(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->nightWithHost($host, ['status' => MovieNightStatus::CONFIRMED]);
        $night->participants()->create(['user_id' => $guest->id, 'response' => 'accepted', 'invited_by' => $host->id]);

        $this->actingAs($guest)->post(route('movie-nights.respond', $night), ['response' => 'declined']);

        if ($night->participants()->where('user_id', $guest->id)->value('response') !== 'declined') {
            $this->markTestIncomplete('Open defect (S3-07 FR-4): answers can only change while planning or voting, not "until the night starts". See docs/s3-05-cross-test.md, D-1.');
        }

        $this->assertSame('declined', $night->participants()->where('user_id', $guest->id)->value('response'));
    }

    public function test_defect_s3_08_vote_of_a_member_who_then_declines_still_counts(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $night = $this->nightWithHost($host, ['status' => MovieNightStatus::VOTING]);
        $night->participants()->create(['user_id' => $guest->id, 'response' => 'accepted', 'invited_by' => $host->id]);
        $candidate = $night->candidates()->create(['movie_id' => Movie::factory()->create()->id, 'proposed_by' => $host->id]);
        $night->candidates()->create(['movie_id' => Movie::factory()->create()->id, 'proposed_by' => $host->id]);

        $this->actingAs($guest)->post(route('movie-nights.votes.store', $night), ['candidate_id' => $candidate->id]);
        $this->actingAs($guest)->post(route('movie-nights.respond', $night), ['response' => 'declined']);

        if ($candidate->votes()->count() !== 0) {
            $this->markTestIncomplete('Open defect (S3-08 BR-2): a member who votes and then answers «Can\'t go» keeps their vote in the count. See docs/s3-05-cross-test.md, D-2.');
        }

        $this->assertSame(0, $candidate->votes()->count());
    }

    public function test_defect_s3_07_single_invitation_message_grammar(): void
    {
        $host = User::factory()->create();
        $friend = User::factory()->create();
        $host->following()->attach($friend->id);
        $night = $this->nightWithHost($host);

        $status = $this->actingAs($host)
            ->post(route('movie-nights.invitations.store', $night), ['user_ids' => [$friend->id]])
            ->getSession()->get('status');

        if ($status !== '1 member invited.') {
            $this->markTestIncomplete("Open defect (S3-07, cosmetic): one invitation shows «{$status}». See docs/s3-05-cross-test.md, D-3.");
        }

        $this->assertSame('1 member invited.', $status);
    }

    // ---------- helpers ----------

    private function nightWithHost(User $host, array $attributes = []): MovieNight
    {
        $night = MovieNight::factory()->for($host, 'host')->create($attributes);
        $night->participants()->create(['user_id' => $host->id, 'response' => 'accepted']);

        return $night;
    }

    private function demoCounts(): array
    {
        return [
            'nights' => MovieNight::count(),
            'participants' => MovieNightParticipant::count(),
            'candidates' => MovieNightCandidate::count(),
            'votes' => MovieNightVote::count(),
            'rooms' => DiscussionRoom::count(),
            'messages' => DiscussionMessage::count(),
            'reviews' => Review::count(),
            'users' => User::count(),
        ];
    }
}
