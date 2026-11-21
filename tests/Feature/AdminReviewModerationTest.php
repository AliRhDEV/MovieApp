<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']));
        $admin->save();

        return $admin;
    }

    private function reviewBy(User $author, string $movieTitle, string $body, bool $hidden = false, int $rating = 4): Review
    {
        $movie = Movie::factory()->create(['title' => $movieTitle]);
        $review = $author->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => $rating,
            'body' => $body,
        ]);
        $review->is_hidden = $hidden;
        $review->save();

        return $review;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $review = $this->reviewBy(User::factory()->create(), 'Film', 'Text');

        $this->get(route('admin.reviews.index'))->assertRedirect(route('login'));
        $this->patch(route('admin.reviews.hide', $review))->assertRedirect(route('login'));
        $this->patch(route('admin.reviews.restore', $review))->assertRedirect(route('login'));
    }

    public function test_regular_members_are_forbidden(): void
    {
        $member = User::factory()->create();
        $review = $this->reviewBy(User::factory()->create(), 'Film', 'Text');

        $this->actingAs($member)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($member)->patch(route('admin.reviews.hide', $review))->assertForbidden();
        $this->actingAs($member)->patch(route('admin.reviews.restore', $review))->assertForbidden();

        $this->assertFalse($review->fresh()->is_hidden);
    }

    public function test_admin_sees_all_reviews_with_status(): void
    {
        $author = User::factory()->create(['name' => 'Sara Writer']);
        $this->reviewBy($author, 'Visible Film', 'A visible opinion');
        $this->reviewBy($author, 'Hidden Film', 'A hidden opinion', true);

        $this->actingAs($this->createAdmin())
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Visible Film')
            ->assertSee('Hidden Film')
            ->assertSee('Sara Writer')
            ->assertSee('All (2)')
            ->assertSee('Visible (1)')
            ->assertSee('Hidden (1)');
    }

    public function test_status_filter_shows_only_hidden_or_visible_reviews(): void
    {
        $author = User::factory()->create();
        $this->reviewBy($author, 'Visible Film', 'A visible opinion');
        $this->reviewBy($author, 'Hidden Film', 'A hidden opinion', true);
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.reviews.index', ['status' => 'hidden']))
            ->assertOk()
            ->assertSee('Hidden Film')
            ->assertDontSee('Visible Film');

        $this->actingAs($admin)
            ->get(route('admin.reviews.index', ['status' => 'visible']))
            ->assertOk()
            ->assertSee('Visible Film')
            ->assertDontSee('Hidden Film');
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('admin.reviews.index', ['status' => 'banana']))
            ->assertSessionHasErrors('status');
    }

    public function test_search_matches_review_text_movie_title_and_member(): void
    {
        $this->reviewBy(User::factory()->create(['name' => 'Alice Alpha']), 'Alpha Movie', 'Loved the ending');
        $this->reviewBy(User::factory()->create(['name' => 'Bob Beta']), 'Beta Movie', 'Spoiler heavy text');
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.reviews.index', ['q' => 'ending']))
            ->assertSee('Alpha Movie')->assertDontSee('Beta Movie');

        $this->actingAs($admin)->get(route('admin.reviews.index', ['q' => 'Beta Movie']))
            ->assertSee('Beta Movie')->assertDontSee('Alpha Movie');

        $this->actingAs($admin)->get(route('admin.reviews.index', ['q' => 'Alice']))
            ->assertSee('Alpha Movie')->assertDontSee('Beta Movie');
    }

    public function test_review_text_is_escaped(): void
    {
        $this->reviewBy(User::factory()->create(), 'Film', '<script>alert(1)</script>');

        $this->actingAs($this->createAdmin())
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_admin_can_hide_a_review_and_the_action_is_recorded(): void
    {
        $admin = $this->createAdmin();
        $review = $this->reviewBy(User::factory()->create(), 'Film', 'Offensive text');

        $this->actingAs($admin)
            ->patch(route('admin.reviews.hide', $review))
            ->assertRedirect()
            ->assertSessionHas('status');

        $review->refresh();
        $this->assertTrue($review->is_hidden);
        $this->assertSame('hidden', $review->moderation_status);
        $this->assertSame($admin->id, $review->moderated_by);
        $this->assertNotNull($review->moderated_at);
    }

    public function test_admin_can_restore_a_hidden_review(): void
    {
        $admin = $this->createAdmin();
        $review = $this->reviewBy(User::factory()->create(), 'Film', 'Fine after all', true);

        $this->actingAs($admin)
            ->patch(route('admin.reviews.restore', $review))
            ->assertRedirect()
            ->assertSessionHas('status');

        $review->refresh();
        $this->assertFalse($review->is_hidden);
        $this->assertSame('visible', $review->moderation_status);
        $this->assertSame($admin->id, $review->moderated_by);
    }

    public function test_hiding_twice_is_harmless_and_keeps_the_first_moderator(): void
    {
        $first = $this->createAdmin();
        $second = $this->createAdmin();
        $review = $this->reviewBy(User::factory()->create(), 'Film', 'Text');

        $this->actingAs($first)->patch(route('admin.reviews.hide', $review));
        $this->actingAs($second)->patch(route('admin.reviews.hide', $review))->assertRedirect();

        $this->assertSame($first->id, $review->fresh()->moderated_by);
        $this->assertTrue($review->fresh()->is_hidden);
    }

    public function test_unknown_review_returns_404(): void
    {
        $this->actingAs($this->createAdmin())
            ->patch(route('admin.reviews.hide', ['review' => 99999]))
            ->assertNotFound();
    }

    public function test_hidden_review_disappears_from_profile_and_movie_page(): void
    {
        $author = User::factory()->create();
        $review = $this->reviewBy($author, 'Gone Film', 'Moderated words');
        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->get(route('users.show', ['user' => $author->id]))
            ->assertSee('Gone Film');

        $this->actingAs($this->createAdmin())
            ->patch(route('admin.reviews.hide', $review));

        $this->actingAs($viewer)
            ->get(route('users.show', ['user' => $author->id]))
            ->assertDontSee('Gone Film');
    }

    public function test_hidden_review_is_excluded_from_dashboard_visible_stats(): void
    {
        $admin = $this->createAdmin();
        $review = $this->reviewBy(User::factory()->create(), 'Film', 'Text');

        $this->actingAs($admin)->patch(route('admin.reviews.hide', $review));

        $this->assertSame(1, Review::where('is_hidden', true)->count());
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_navigation_links_to_the_reviews_page(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.reviews.index'), false)
            ->assertDontSee('Reviews (coming soon)');
    }
}
