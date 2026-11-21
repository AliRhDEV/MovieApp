<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    private function reviewBy(User $author, string $movieTitle, bool $hidden = false, ?Carbon $at = null): Review
    {
        $movie = Movie::factory()->create(['title' => $movieTitle]);
        $review = $author->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => 4,
            'body' => 'Opinion about '.$movieTitle,
        ]);
        $review->is_hidden = $hidden;

        if ($at) {
            $review->created_at = $at;
        }

        $review->save();

        return $review;
    }

    private function listBy(User $owner, string $title, bool $public = true, ?Carbon $at = null): MovieList
    {
        $list = MovieList::factory()->for($owner, 'user')->create([
            'title' => $title,
            'is_public' => $public,
        ]);

        if ($at) {
            $list->created_at = $at;
            $list->save();
        }

        return $list;
    }

    private function viewerFollowing(User ...$people): User
    {
        $viewer = User::factory()->create();
        $viewer->following()->attach(collect($people)->pluck('id')->all());

        return $viewer;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('feed.index'))->assertRedirect(route('login'));
    }

    public function test_following_nobody_shows_a_helpful_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('feed.index'))
            ->assertOk()
            ->assertSee('You are not following anyone yet');
    }

    public function test_followed_members_without_activity_show_a_different_message(): void
    {
        $viewer = $this->viewerFollowing(User::factory()->create());

        $this->actingAs($viewer)
            ->get(route('feed.index'))
            ->assertOk()
            ->assertSee('Nothing to show yet')
            ->assertDontSee('You are not following anyone yet');
    }

    public function test_feed_shows_reviews_and_public_lists_of_followed_members(): void
    {
        $author = User::factory()->create(['name' => 'Sara Movie']);
        $this->reviewBy($author, 'Followed Review Film');
        $this->listBy($author, 'Followed Public List');

        $this->actingAs($this->viewerFollowing($author))
            ->get(route('feed.index'))
            ->assertOk()
            ->assertSee('Sara Movie')
            ->assertSee('Followed Review Film')
            ->assertSee('Opinion about Followed Review Film')
            ->assertSee('Followed Public List');
    }

    public function test_activity_of_members_you_do_not_follow_is_not_shown(): void
    {
        $followed = User::factory()->create();
        $stranger = User::factory()->create();
        $this->reviewBy($followed, 'Seen Film');
        $this->reviewBy($stranger, 'Stranger Film');
        $this->listBy($stranger, 'Stranger List');

        $this->actingAs($this->viewerFollowing($followed))
            ->get(route('feed.index'))
            ->assertSee('Seen Film')
            ->assertDontSee('Stranger Film')
            ->assertDontSee('Stranger List');
    }

    public function test_hidden_reviews_and_private_lists_are_excluded(): void
    {
        $author = User::factory()->create();
        $this->reviewBy($author, 'Moderated Film', true);
        $this->listBy($author, 'Secret List', false);
        $this->reviewBy($author, 'Normal Film');

        $this->actingAs($this->viewerFollowing($author))
            ->get(route('feed.index'))
            ->assertSee('Normal Film')
            ->assertDontSee('Moderated Film')
            ->assertDontSee('Secret List');
    }

    public function test_blocked_private_and_quiet_members_are_excluded(): void
    {
        $blocked = User::factory()->create(['is_blocked' => true]);
        $private = User::factory()->create(['is_profile_public' => false]);
        $quiet = User::factory()->create(['show_activity' => false]);
        $open = User::factory()->create();

        $this->reviewBy($blocked, 'Blocked Film');
        $this->reviewBy($private, 'Private Film');
        $this->reviewBy($quiet, 'Quiet Film');
        $this->reviewBy($open, 'Open Film');

        $this->actingAs($this->viewerFollowing($blocked, $private, $quiet, $open))
            ->get(route('feed.index'))
            ->assertSee('Open Film')
            ->assertDontSee('Blocked Film')
            ->assertDontSee('Private Film')
            ->assertDontSee('Quiet Film');
    }

    public function test_newest_activity_comes_first_across_reviews_and_lists(): void
    {
        $author = User::factory()->create();
        $this->reviewBy($author, 'Oldest Film', false, now()->subDays(3));
        $this->listBy($author, 'Middle List', true, now()->subDays(2));
        $this->reviewBy($author, 'Newest Film', false, now()->subDay());

        $this->actingAs($this->viewerFollowing($author))
            ->get(route('feed.index'))
            ->assertSeeInOrder(['Newest Film', 'Middle List', 'Oldest Film']);
    }

    public function test_feed_is_paginated(): void
    {
        $author = User::factory()->create();

        foreach (range(1, 17) as $number) {
            $this->reviewBy($author, sprintf('Paged Film %02d', $number), false, now()->subMinutes(100 - $number));
        }

        $viewer = $this->viewerFollowing($author);

        $this->actingAs($viewer)
            ->get(route('feed.index'))
            ->assertSee('Paged Film 17')
            ->assertDontSee('Paged Film 01')
            ->assertSee('Page 1 of 2');

        $this->actingAs($viewer)
            ->get(route('feed.index', ['page' => 2]))
            ->assertSee('Paged Film 01')
            ->assertDontSee('Paged Film 17');
    }

    public function test_invalid_page_numbers_fall_back_to_the_first_page(): void
    {
        $author = User::factory()->create();
        $this->reviewBy($author, 'Only Film');
        $viewer = $this->viewerFollowing($author);

        $this->actingAs($viewer)->get(route('feed.index', ['page' => 'abc']))->assertOk()->assertSee('Only Film');
        $this->actingAs($viewer)->get(route('feed.index', ['page' => -5]))->assertOk()->assertSee('Only Film');
    }

    public function test_unfollowing_removes_the_member_from_the_feed(): void
    {
        $author = User::factory()->create();
        $this->reviewBy($author, 'Gone After Unfollow');
        $viewer = $this->viewerFollowing($author);

        $this->actingAs($viewer)->get(route('feed.index'))->assertSee('Gone After Unfollow');

        $viewer->following()->detach($author->id);

        $this->actingAs($viewer)->get(route('feed.index'))->assertDontSee('Gone After Unfollow');
    }

    public function test_feed_links_to_the_movie_the_author_and_the_list(): void
    {
        $author = User::factory()->create();
        $review = $this->reviewBy($author, 'Linked Film');
        $list = $this->listBy($author, 'Linked List');

        $this->actingAs($this->viewerFollowing($author))
            ->get(route('feed.index'))
            ->assertSee(route('movies.show', ['id' => $review->movie->tmdb_id]), false)
            ->assertSee(route('users.show', ['user' => $author->id]), false)
            ->assertSee(route('lists.show', ['list' => $list->id]), false);
    }

    public function test_member_text_is_escaped(): void
    {
        $author = User::factory()->create(['name' => '<b>Bold Name</b>']);
        $this->reviewBy($author, '<script>alert(1)</script>');

        $this->actingAs($this->viewerFollowing($author))
            ->get(route('feed.index'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>Bold Name</b>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_navigation_links_to_the_feed(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('feed.index'))
            ->assertSee(route('feed.index'), false)
            ->assertSee('Feed');
    }
}
