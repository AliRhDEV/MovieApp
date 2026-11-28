<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\CalendarSyncEvent;
use App\Models\DiscussionRoom;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieCredit;
use App\Models\MovieList;
use App\Models\MovieListItem;
use App\Models\MovieNight;
use App\Models\MovieNightCandidate;
use App\Models\MovieNightParticipant;
use App\Models\MovieNightVote;
use App\Models\User;
use App\Models\WatchHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S4-14 FR-3: the Eloquent relationships that the coverage report showed as never loaded.
 * Each test builds the rows with the factories and checks the relationship returns them.
 */
class ModelRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_badge_users_carry_the_award_date(): void
    {
        $badge = Badge::create(['key' => 'first-review', 'name' => 'First review', 'description' => 'Wrote a review', 'icon' => 'pen']);
        $user = User::factory()->create();
        $badge->users()->attach($user, ['awarded_at' => '2026-11-01 10:00:00']);

        $awarded = $badge->users()->first();

        $this->assertTrue($awarded->is($user));
        $this->assertSame('2026-11-01', $awarded->pivot->awarded_at->toDateString());
    }

    public function test_genre_movies_and_users_who_prefer_it(): void
    {
        $genre = Genre::factory()->create();
        $movie = Movie::factory()->create();
        $user = User::factory()->create();
        $genre->movies()->attach($movie);
        $genre->preferredByUsers()->attach($user);

        $this->assertTrue($genre->movies->first()->is($movie));
        $this->assertTrue($genre->preferredByUsers->first()->is($user));
        $this->assertTrue($movie->genres->first()->is($genre));
    }

    public function test_person_credits_movies_and_users_who_prefer_them(): void
    {
        $credit = MovieCredit::factory()->create(['credit_type' => 'actor', 'character_name' => 'Neo']);
        $person = $credit->person;
        $user = User::factory()->create();
        $person->preferredByUsers()->attach($user);

        $this->assertTrue($person->credits->first()->is($credit));
        $this->assertSame('Neo', $person->movies->first()->pivot->character_name);
        $this->assertTrue($person->preferredByUsers->first()->is($user));
        $this->assertTrue($credit->movie->people->first()->is($person));
    }

    public function test_calendar_sync_event_belongs_to_user_movie_and_night(): void
    {
        $night = MovieNight::factory()->create();
        $movie = Movie::factory()->create();
        $event = CalendarSyncEvent::factory()->create([
            'movie_id' => $movie->id,
            'movie_night_id' => $night->id,
            'sequence' => '3',
        ]);

        $this->assertTrue($event->user->is(User::find($event->user_id)));
        $this->assertTrue($event->movie->is($movie));
        $this->assertTrue($event->movieNight->is($night));
        $this->assertSame(3, $event->sequence);
        $this->assertTrue($movie->calendarSyncEvents->first()->is($event));
    }

    public function test_movie_list_item_knows_its_list_movie_and_who_added_it(): void
    {
        $adder = User::factory()->create();
        $item = MovieListItem::factory()->create(['added_by' => $adder->id]);

        $this->assertTrue($item->movieList->is(MovieList::find($item->movie_list_id)));
        $this->assertTrue($item->adder->is($adder));
        $this->assertTrue($item->movie->movieListItems->first()->is($item));
    }

    public function test_movie_list_item_adder_is_null_once_the_account_is_gone(): void
    {
        $adder = User::factory()->create();
        $item = MovieListItem::factory()->create(['added_by' => $adder->id]);
        $adder->delete();

        $this->assertNull($item->fresh()->adder);
    }

    public function test_movie_night_candidate_relations(): void
    {
        $candidate = MovieNightCandidate::factory()->create();
        $participant = MovieNightParticipant::factory()->create(['movie_night_id' => $candidate->movie_night_id]);
        MovieNightVote::create(['movie_night_candidate_id' => $candidate->id, 'movie_night_participant_id' => $participant->id]);

        $this->assertTrue($candidate->movieNight->is(MovieNight::find($candidate->movie_night_id)));
        $this->assertTrue($candidate->proposer->is(User::find($candidate->proposed_by)));
        $this->assertCount(1, $candidate->votes);
        $this->assertTrue($candidate->movie->movieNightCandidates->first()->is($candidate));
    }

    public function test_movie_history_nights_and_discussion_rooms(): void
    {
        $movie = Movie::factory()->create();
        $history = WatchHistory::factory()->create(['movie_id' => $movie->id]);
        $night = MovieNight::factory()->create(['selected_movie_id' => $movie->id]);
        $room = DiscussionRoom::factory()->create(['movie_id' => $movie->id]);

        $this->assertTrue($movie->watchHistory->first()->is($history));
        $this->assertTrue($movie->selectedForMovieNights->first()->is($night));
        $this->assertTrue($movie->discussionRooms->first()->is($room));
    }
}
