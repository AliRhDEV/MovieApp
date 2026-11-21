<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function review(User $author, Movie $movie, string $body = 'Good movie'): Review
    {
        return $author->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => 4,
            'body' => $body,
        ]);
    }

    public function test_guests_are_redirected_and_invalid_period_is_rejected(): void
    {
        $this->get('/leaderboard')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get('/leaderboard?period=year')
            ->assertSessionHasErrors('period');
    }

    public function test_scores_count_each_review_once_and_tie_break_by_likes_then_first_review(): void
    {
        $viewer = User::factory()->create();
        $movie = Movie::factory()->create();
        $twoReviews = User::factory()->create(['name' => 'Two Reviews']);
        $moreLikes = User::factory()->create(['name' => 'More Likes']);
        $old = User::factory()->create(['name' => 'Older First']);
        $new = User::factory()->create(['name' => 'Newer First']);

        $first = $this->review($twoReviews, $movie);
        $this->review($twoReviews, Movie::factory()->create());
        $liked = $this->review($moreLikes, $movie);
        $this->review($old, Movie::factory()->create());
        $this->review($new, Movie::factory()->create());

        // Equal score 5: three likes break the tie against two reviews and one like.
        $viewer->reviewLikes()->create(['review_id' => $first->id]);
        foreach ([$viewer, $twoReviews, $old] as $liker) {
            $liker->reviewLikes()->create(['review_id' => $liked->id]);
        }

        DB::table('reviews')->where('user_id', $old->id)
            ->update(['created_at' => now()->subDays(5)->toDateTimeString()]);
        DB::table('reviews')->where('user_id', $new->id)
            ->update(['created_at' => now()->subDay()->toDateTimeString()]);

        $this->actingAs($viewer)->get('/leaderboard?period=all')
            ->assertOk()
            ->assertSeeInOrder(['More Likes', 'Two Reviews', 'Older First', 'Newer First'])
            ->assertSee('5 points')
            ->assertSee('2 reviews')
            ->assertSee('3 likes');
    }

    public function test_private_blocked_inactive_and_hidden_reviews_do_not_count(): void
    {
        $viewer = User::factory()->create();
        $movie = Movie::factory()->create();
        $visible = User::factory()->create(['name' => 'Visible Reviewer']);
        $private = User::factory()->create(['name' => 'Private Reviewer', 'is_profile_public' => false]);
        $inactive = User::factory()->create(['name' => 'Inactive Reviewer', 'show_activity' => false]);
        $blocked = User::factory()->create(['name' => 'Blocked Reviewer', 'is_blocked' => true]);
        $hiddenOnly = User::factory()->create(['name' => 'Hidden Reviewer']);

        foreach ([$visible, $private, $inactive, $blocked, $hiddenOnly] as $author) {
            $review = $this->review($author, $movie);
            if ($author->is($hiddenOnly)) {
                $review->is_hidden = true;
                $review->save();
                $viewer->reviewLikes()->create(['review_id' => $review->id]);
            }
        }

        $this->actingAs($viewer)->get('/leaderboard?period=all')
            ->assertOk()
            ->assertSee('Visible Reviewer')
            ->assertDontSee('Private Reviewer')
            ->assertDontSee('Inactive Reviewer')
            ->assertDontSee('Blocked Reviewer')
            ->assertDontSee('Hidden Reviewer');
    }

    public function test_periods_start_in_beirut_and_week_starts_on_monday(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20 12:00:00', 'Asia/Beirut')->utc());

        $viewer = User::factory()->create();
        $movie = Movie::factory()->create();
        $old = User::factory()->create(['name' => 'Last Month Reviewer']);
        $lastWeek = User::factory()->create(['name' => 'Last Week Reviewer']);
        $thisWeek = User::factory()->create(['name' => 'Monday Reviewer']);

        foreach ([
            [$old, '2026-10-31 23:59:59'],
            [$lastWeek, '2026-11-15 23:59:59'],
            [$thisWeek, '2026-11-16 00:00:00'],
        ] as [$author, $beirutDate]) {
            $review = $this->review($author, $movie);
            DB::table('reviews')->where('id', $review->id)->update([
                'created_at' => Carbon::parse($beirutDate, 'Asia/Beirut')->utc()->toDateTimeString(),
            ]);
        }

        $this->actingAs($viewer)->get('/leaderboard?period=week')
            ->assertOk()->assertSee('Monday Reviewer')
            ->assertDontSee('Last Week Reviewer')->assertDontSee('Last Month Reviewer');
        $this->get('/leaderboard')->assertOk()
            ->assertSee('Last Week Reviewer')->assertSee('Monday Reviewer')
            ->assertDontSee('Last Month Reviewer');
        $this->get('/leaderboard?period=all')->assertOk()->assertSee('Last Month Reviewer');

        $this->travelBack();
    }

    public function test_own_rank_appears_below_top_twenty_and_top_three_have_medals(): void
    {
        $viewer = User::factory()->create(['name' => 'Rank Twenty One']);
        $movie = Movie::factory()->create();

        for ($i = 0; $i < 20; $i++) {
            $review = $this->review(User::factory()->create(), $movie);
            $viewer->reviewLikes()->create(['review_id' => $review->id]);
        }
        $this->review($viewer, $movie);

        $this->actingAs($viewer)->get('/leaderboard?period=all')
            ->assertOk()
            ->assertSee('You: #21 with 2 points')
            ->assertSee('🥇 Gold')
            ->assertSee('🥈 Silver')
            ->assertSee('🥉 Bronze')
            ->assertDontSee(route('users.follow', ['user' => $viewer->id]), false);
    }

    public function test_cached_results_refresh_after_cache_clear_and_links_are_available(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create(['name' => 'Cached Reviewer']);
        $movie = Movie::factory()->create();
        $review = $this->review($author, $movie);

        $this->actingAs($viewer)->get('/leaderboard')->assertOk()
            ->assertSee('2 points')
            ->assertSee(route('users.follow', ['user' => $author->id]), false);

        $viewer->reviewLikes()->create(['review_id' => $review->id]);
        $this->get('/leaderboard')->assertSee('2 points');
        Cache::flush();
        $this->get('/leaderboard')->assertSee('3 points');

        $this->post(route('users.follow', ['user' => $author->id]))->assertRedirect();
        $this->get('/leaderboard')->assertSee('Unfollow');
        $this->get(route('lists.public'))->assertSee('Top reviewers');
        $this->get(route('movies.index'))->assertSee(route('leaderboard.index'), false);
    }
}
