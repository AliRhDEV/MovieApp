<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieReviewSummary;
use App\Models\User;
use App\Services\ActivityFeedService;
use App\Support\MovieNightStatus;
use Database\Seeders\ShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShowcaseSeederTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        'users', 'movies', 'genres', 'movie_genre', 'people', 'movie_credits', 'user_genre_preferences',
        'user_person_preferences', 'user_follows', 'reviews', 'review_likes', 'watch_history', 'watchlist_items',
        'movie_lists', 'movie_list_items', 'movie_list_collaborators', 'movie_nights', 'movie_night_participants',
        'movie_night_candidates', 'movie_night_votes', 'discussion_rooms', 'discussion_room_members',
        'discussion_messages', 'calendar_sync_events', 'user_badges', 'notifications', 'movie_review_summaries',
        'ai_requests',
    ];

    public function test_it_fills_every_feature_and_can_run_twice(): void
    {
        $this->seed(ShowcaseSeeder::class);

        foreach (self::TABLES as $table) {
            $this->assertGreaterThan(0, DB::table($table)->count(), "{$table} is empty");
        }

        $this->assertSame(30, User::count());
        $this->assertSame(68, Movie::count());
        $this->assertSame('admin', User::where('email', 'rita.azar@example.test')->firstOrFail()->role->name);

        $counts = collect(self::TABLES)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()]);

        $this->seed(ShowcaseSeeder::class);

        $this->assertEquals($counts, collect(self::TABLES)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()]));
    }

    public function test_members_can_sign_in_and_the_feed_shows_their_friends(): void
    {
        $this->seed(ShowcaseSeeder::class);

        $this->post(route('login'), ['email' => 'lea.haddad@example.test', 'password' => 'password'])
            ->assertRedirect();
        $this->assertAuthenticated();

        $feed = app(ActivityFeedService::class);
        $lea = User::where('email', 'lea.haddad@example.test')->firstOrFail();
        $elias = User::where('email', 'elias.saad@example.test')->firstOrFail();

        $this->assertGreaterThan(20, $feed->for($lea)['activities']->count());
        $this->assertSame(0, $feed->for($elias)['following_count']);
        $this->assertNull($elias->preferences_completed_at);
    }

    public function test_badges_follow_the_real_rules(): void
    {
        $this->seed(ShowcaseSeeder::class);

        $karim = User::where('email', 'karim.nassar@example.test')->firstOrFail();

        $this->assertGreaterThanOrEqual(25, $karim->followers()->count());
        $this->assertEqualsCanonicalizing(
            ['first_review', 'critic_10', 'watcher_10', 'watcher_50', 'curator', 'popular_5', 'popular_25', 'host', 'talker', 'explorer'],
            $karim->badges()->pluck('key')->all()
        );
        $this->assertTrue(User::where('email', 'lea.haddad@example.test')->firstOrFail()->badges()->where('key', 'curator')->exists());
    }

    public function test_the_data_is_consistent(): void
    {
        $this->seed(ShowcaseSeeder::class);

        // Nobody reviews a movie they never watched.
        $this->assertSame(0, DB::table('reviews')
            ->whereNotExists(fn ($query) => $query->from('watch_history')
                ->whereColumn('watch_history.user_id', 'reviews.user_id')
                ->whereColumn('watch_history.movie_id', 'reviews.movie_id'))
            ->count());

        // Nothing happened in the future, except upcoming movie nights.
        foreach (['reviews', 'review_likes', 'watch_history', 'watchlist_items', 'movie_lists', 'discussion_messages', 'notifications', 'user_follows'] as $table) {
            $this->assertSame(0, DB::table($table)->where('created_at', '>', now())->count(), $table);
        }

        // A watchlist only holds movies the member has not watched yet.
        $this->assertSame(0, DB::table('watchlist_items')
            ->join('watch_history', fn ($join) => $join->on('watch_history.user_id', '=', 'watchlist_items.user_id')
                ->on('watch_history.movie_id', '=', 'watchlist_items.movie_id'))
            ->count());

        $this->assertSame(0, DB::table('user_follows')->whereColumn('follower_id', 'following_id')->count());
        $this->assertTrue(DB::table('reviews')->where('is_hidden', true)->exists());
        $this->assertTrue(DB::table('discussion_messages')->where('is_hidden', true)->exists());

        foreach (MovieNightStatus::VALUES as $status) {
            $this->assertTrue(DB::table('movie_nights')->where('status', $status)->exists(), $status);
        }

        // The summaries match the reviews, so the AI is not asked to write them again.
        $this->assertGreaterThan(5, MovieReviewSummary::count());
        $this->assertSame(0, MovieReviewSummary::where('is_stale', true)->count());
    }
}
