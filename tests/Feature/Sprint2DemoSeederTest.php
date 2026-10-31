<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieListItem;
use App\Models\MovieNightCandidate;
use App\Models\MovieNightParticipant;
use App\Models\MovieNightVote;
use App\Models\DiscussionMessage;
use App\Models\CalendarSyncEvent;
use App\Models\SocialAccount;
use App\Models\ReviewLike;
use App\Models\User;
use Database\Seeders\Sprint2DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Sprint2DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_seed_creates_the_sprint2_demo_and_can_run_twice(): void
    {
        $this->seed();

        $this->assertSame(10, User::count());
        $this->assertSame(1, User::where('is_blocked', true)->count());
        $this->assertSame('admin', User::where('email', 'demo-admin@example.test')->firstOrFail()->role->name);
        $this->assertSame(20, Movie::count());
        $this->assertTrue(Movie::where('tmdb_id', 550)->exists());

        foreach (['reviews', 'watchlist_items', 'watch_history', 'movie_lists',
            'movie_list_items', 'user_follows', 'review_likes', 'notifications',
            'movie_credits', 'movie_nights', 'movie_night_candidates',
            'movie_night_participants', 'movie_night_votes', 'discussion_rooms',
            'discussion_messages', 'calendar_sync_events', 'social_accounts',
            'user_genre_preferences', 'user_person_preferences'] as $table) {
            $this->assertGreaterThan(0, DB::table($table)->count(), $table);
        }

        $this->assertGreaterThan(0, DB::table('movie_lists')->where('is_public', true)->count());
        $this->assertGreaterThan(0, DB::table('movie_lists')->where('is_public', false)->count());

        $counts = [
            'users' => User::count(),
            'movies' => Movie::count(),
            'reviews' => DB::table('reviews')->count(),
            'lists' => DB::table('movie_lists')->count(),
            'follows' => DB::table('user_follows')->count(),
            'likes' => DB::table('review_likes')->count(),
            'notifications' => DB::table('notifications')->count(),
        ];

        $this->seed(Sprint2DemoSeeder::class);

        $this->assertSame($counts, [
            'users' => User::count(),
            'movies' => Movie::count(),
            'reviews' => DB::table('reviews')->count(),
            'lists' => DB::table('movie_lists')->count(),
            'follows' => DB::table('user_follows')->count(),
            'likes' => DB::table('review_likes')->count(),
            'notifications' => DB::table('notifications')->count(),
        ]);
    }

    public function test_new_entity_factories_create_related_rows(): void
    {
        $this->assertModelExists(MovieListItem::factory()->create());
        $this->assertModelExists(MovieNightCandidate::factory()->create());
        $this->assertModelExists(MovieNightParticipant::factory()->create());
        $vote = MovieNightVote::factory()->create();
        $this->assertSame($vote->participant->movie_night_id, $vote->candidate->movie_night_id);
        $this->assertModelExists(DiscussionMessage::factory()->create());
        $this->assertModelExists(CalendarSyncEvent::factory()->create());
        $this->assertModelExists(SocialAccount::factory()->create());
        $this->assertModelExists(ReviewLike::factory()->create());
    }
}
