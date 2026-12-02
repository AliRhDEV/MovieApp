<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\Role;
use App\Models\User;
use App\Services\ReviewCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** S4-01: comments on reviews. */
class ReviewCommentTest extends TestCase
{
    use RefreshDatabase;

    private Movie $movie;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.token' => 'test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205,
                'title' => 'Inception',
                'credits' => ['cast' => [], 'crew' => []],
            ]),
        ]);

        $this->movie = Movie::factory()->create(['tmdb_id' => 27205, 'title' => 'Inception']);
    }

    private function reviewBy(User $author, array $attributes = []): Review
    {
        $review = $author->reviews()->create(['movie_id' => $this->movie->id, 'rating' => 4, 'body' => 'Loved the ending.']);
        if ($attributes) {
            $review->forceFill($attributes)->save();
        }

        return $review;
    }

    private function comment(User $author, Review $review, string $body = 'Nice one', ?ReviewComment $parent = null): ReviewComment
    {
        return app(ReviewCommentService::class)->post($review, $author, $body, $parent?->id);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']));
        $admin->save();

        return $admin;
    }

    private function notificationKinds(User $user): array
    {
        return $user->fresh()->notifications->pluck('data.kind')->all();
    }

    public function test_ac1_a_member_comments_and_the_review_author_is_notified(): void
    {
        $author = User::factory()->create();
        $review = $this->reviewBy($author);
        $member = User::factory()->create(['name' => 'Demo Three']);

        $this->actingAs($member)
            ->from(route('movies.show', 27205))
            ->post(route('comments.store', $review), ['body' => 'Did you notice the music at the end?'])
            ->assertRedirect(route('movies.show', 27205))
            ->assertSessionHasNoErrors();

        $comment = ReviewComment::sole();
        $this->assertSame($member->id, $comment->user_id);
        $this->assertNull($comment->parent_id);
        $this->assertSame(['review_commented'], $this->notificationKinds($author));
        $this->assertSame([], $this->notificationKinds($member));

        $this->actingAs($author)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Demo Three')
            ->assertSee(route('comments.index', $review).'#comment-'.$comment->id, false);
    }

    public function test_a_reply_notifies_the_parent_author_once_and_nobody_about_their_own_action(): void
    {
        $author = User::factory()->create();
        $review = $this->reviewBy($author);
        $member = User::factory()->create();

        $comment = $this->comment($member, $review, 'Did you notice the music?');
        // The review author answers: the commenter is told, the author is not told about their own reply.
        $this->actingAs($author)->post(route('comments.store', $review), ['body' => 'Yes!', 'parent_id' => $comment->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(['review_commented'], $this->notificationKinds($author));
        $this->assertSame(['comment_replied'], $this->notificationKinds($member));

        // A third member replies to the author's own comment: the author gets one notification, not two.
        $own = $this->comment($author, $review, 'Thanks all');
        $this->comment(User::factory()->create(), $review, 'Welcome', $own);
        $this->assertSame(['comment_replied', 'review_commented'], collect($this->notificationKinds($author))->sort()->values()->all());
    }

    public function test_ac2_a_reply_to_a_reply_is_refused(): void
    {
        $review = $this->reviewBy(User::factory()->create());
        $member = User::factory()->create();
        $comment = $this->comment($member, $review);
        $reply = $this->comment(User::factory()->create(), $review, 'Reply', $comment);

        $this->actingAs($member)
            ->post(route('comments.store', $review), ['body' => 'Deeper', 'parent_id' => $reply->id])
            ->assertSessionHasErrorsIn('comment', ['parent_id' => 'You can only reply to a comment, not to a reply.']);

        // A comment of another review cannot be the parent either.
        $other = $this->comment($member, $this->reviewBy(User::factory()->create()));
        $this->post(route('comments.store', $review), ['body' => 'Wrong review', 'parent_id' => $other->id])
            ->assertSessionHasErrorsIn('comment', 'parent_id');

        $this->assertSame(3, ReviewComment::count());
    }

    public function test_the_body_must_be_1_to_500_characters(): void
    {
        $review = $this->reviewBy(User::factory()->create());
        $this->actingAs(User::factory()->create());

        $this->post(route('comments.store', $review), ['body' => '   '])->assertSessionHasErrorsIn('comment', 'body');
        $this->post(route('comments.store', $review), ['body' => str_repeat('a', 501)])->assertSessionHasErrorsIn('comment', 'body');
        $this->post(route('comments.store', $review), ['body' => str_repeat('a', 500)])->assertSessionHasNoErrors();
    }

    public function test_ac3_a_hidden_review_cannot_get_comments(): void
    {
        $review = $this->reviewBy(User::factory()->create(), ['is_hidden' => true]);

        $this->actingAs(User::factory()->create())
            ->post(route('comments.store', $review), ['body' => 'Hello'])
            ->assertNotFound();
        $this->get(route('comments.index', $review))->assertNotFound();
        $this->assertSame(0, ReviewComment::count());
    }

    public function test_ac4_the_author_can_edit_for_15_minutes(): void
    {
        $member = User::factory()->create();
        $review = $this->reviewBy(User::factory()->create());
        $comment = $this->comment($member, $review, 'Frist');

        $this->travel(10)->minutes();
        $this->actingAs($member)->put(route('comments.update', $comment), ['body' => 'First'])->assertSessionHasNoErrors();
        $this->assertSame('First', $comment->fresh()->body);
        $this->assertNotNull($comment->fresh()->edited_at);
        $this->get(route('comments.index', $review))->assertSee('edited');

        $this->actingAs(User::factory()->create())->put(route('comments.update', $comment), ['body' => 'Not mine'])->assertForbidden();

        $this->travel(10)->minutes();
        $this->actingAs($member)->put(route('comments.update', $comment), ['body' => 'Too late'])->assertForbidden();
        $this->assertSame('First', $comment->fresh()->body);
    }

    public function test_deleting_a_comment_removes_its_replies_and_only_the_author_or_an_admin_can(): void
    {
        $member = User::factory()->create();
        $review = $this->reviewBy(User::factory()->create());
        $comment = $this->comment($member, $review);
        $this->comment(User::factory()->create(), $review, 'Reply', $comment);
        $second = $this->comment(User::factory()->create(), $review, 'Another');

        $this->actingAs(User::factory()->create())->delete(route('comments.destroy', $comment))->assertForbidden();

        $this->actingAs($member)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertSame([$second->id], ReviewComment::pluck('id')->all());

        $this->actingAs($this->admin())->delete(route('comments.destroy', $second))->assertRedirect();
        $this->assertSame(0, ReviewComment::count());
    }

    public function test_deleting_the_review_deletes_its_comments(): void
    {
        $review = $this->reviewBy(User::factory()->create());
        $comment = $this->comment(User::factory()->create(), $review);
        $this->comment(User::factory()->create(), $review, 'Reply', $comment);

        $review->delete();

        $this->assertSame(0, ReviewComment::count());
    }

    public function test_ac5_an_admin_hides_and_restores_a_comment(): void
    {
        $review = $this->reviewBy(User::factory()->create());
        $comment = $this->comment(User::factory()->create(), $review, 'Something rude');
        $admin = $this->admin();
        $member = User::factory()->create();

        $this->actingAs($member)->patch(route('admin.comments.hide', $comment))->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.comments.hide', $comment))->assertRedirect();
        $comment->refresh();
        $this->assertTrue($comment->is_hidden);
        $this->assertSame($admin->id, $comment->hidden_by);
        $this->assertNotNull($comment->hidden_at);

        $this->actingAs($member)->get(route('movies.show', 27205))
            ->assertSee('Comment hidden by a moderator')
            ->assertDontSee('Something rude');
        // The admin still sees the text, marked as hidden, with a Restore button.
        $this->actingAs($admin)->get(route('movies.show', 27205))
            ->assertSee('Something rude')
            ->assertSee(route('admin.comments.restore', $comment), false);

        $this->actingAs($admin)->patch(route('admin.comments.restore', $comment))->assertRedirect();
        $this->assertFalse($comment->fresh()->is_hidden);
        $this->assertNull($comment->fresh()->hidden_by);
    }

    public function test_ac6_the_movie_page_shows_the_3_newest_and_a_link_to_all(): void
    {
        $review = $this->reviewBy(User::factory()->create());
        $member = User::factory()->create();
        for ($i = 1; $i <= 12; $i++) {
            $this->travel(1)->minutes();
            $this->comment($member, $review, "Comment number {$i}.");
        }

        $page = $this->actingAs($member)->get(route('movies.show', 27205))->assertOk();
        $page->assertSee('Comment number 12.')->assertSee('Comment number 10.')->assertDontSee('Comment number 9.');
        $page->assertSee('Show all comments (12)');
        $page->assertSee('Comments: 12');

        $all = $this->get(route('comments.index', $review))->assertOk();
        $all->assertSee('Comment number 1.')->assertSee('Comment number 12.')->assertDontSee('Show all comments');
    }

    public function test_the_all_comments_page_has_20_top_level_comments_per_page_with_their_replies(): void
    {
        $review = $this->reviewBy(User::factory()->create());
        $member = User::factory()->create();
        $first = $this->comment($member, $review, 'The oldest comment.');
        $this->comment($member, $review, 'A reply to the oldest.', $first);
        for ($i = 1; $i <= 20; $i++) {
            $this->travel(1)->minutes();
            $this->comment($member, $review, "Newer {$i}.");
        }

        $this->actingAs($member)->get(route('comments.index', $review))->assertDontSee('The oldest comment.');
        $this->get(route('comments.index', ['review' => $review, 'page' => 2]))
            ->assertSee('The oldest comment.')
            ->assertSee('A reply to the oldest.');
    }

    public function test_br2_text_is_escaped_and_line_breaks_are_kept(): void
    {
        $review = $this->reviewBy(User::factory()->create());
        $member = User::factory()->create();
        $this->comment($member, $review, "<script>alert(1)</script>\nSecond line");

        $this->actingAs($member)->get(route('movies.show', 27205))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;<br />'."\n".'Second line', false);
    }

    public function test_nfr2_the_21st_comment_in_a_minute_is_refused(): void
    {
        $review = $this->reviewBy(User::factory()->create());
        $this->actingAs(User::factory()->create());

        for ($i = 0; $i < 20; $i++) {
            $this->post(route('comments.store', $review), ['body' => "Comment {$i}"])->assertRedirect();
        }

        $this->post(route('comments.store', $review), ['body' => 'One too many'])->assertStatus(429);
        // Its own limiter: liking still works.
        $this->post(route('reviews.like', $review))->assertRedirect();
    }

    public function test_nfr3_comments_for_the_whole_movie_page_load_in_two_queries(): void
    {
        $member = User::factory()->create();
        $reviews = collect(range(1, 5))->map(fn () => $this->reviewBy(User::factory()->create()));
        foreach ($reviews as $review) {
            foreach (range(1, 4) as $n) {
                $comment = $this->comment($member, $review, "C{$n}");
                $this->comment(User::factory()->create(), $review, "R{$n}", $comment);
            }
        }

        $loaded = Review::query()->whereIn('id', $reviews->pluck('id'))->get();
        DB::enableQueryLog();
        app(ReviewCommentService::class)->attachPreview($loaded);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(2, $queries);
        foreach ($loaded as $review) {
            $this->assertCount(3, $review->previewComments);
            $this->assertSame(['C4', 'C3', 'C2'], $review->previewComments->pluck('body')->all());
            $this->assertSame(['R4'], $review->previewComments->first()->replies->pluck('body')->all());
            $this->assertNotSame('', $review->previewComments->first()->authorName());
        }
    }

    public function test_profile_and_feed_show_the_comment_count(): void
    {
        $author = User::factory()->create();
        $review = $this->reviewBy($author);
        $follower = User::factory()->create();
        $follower->following()->attach($author->id);
        $this->comment($follower, $review);
        $this->comment($follower, $review, 'Second');

        $this->actingAs($follower)->get(route('users.show', $author))->assertSee('Comments: 2');
        $this->get(route('feed.index'))->assertSee('Comments: 2')->assertSee(route('comments.index', $review), false);
    }
}
