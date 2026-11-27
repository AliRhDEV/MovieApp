<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();

        $admin->role()->associate(
            Role::firstOrCreate(['name' => 'admin'])
        );

        $admin->save();

        return $admin;
    }

    private function addReview(
        Movie $movie,
        int $rating,
        bool $hidden = false
    ): void {
        $user = User::factory()->create();

        $review = $user->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => $rating,
            'body' => 'Dashboard test review.',
        ]);

        $review->is_hidden = $hidden;
        $review->save();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_regular_users_cannot_access_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_handles_empty_data(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($admin->name)
            ->assertSee('No movies with visible reviews yet.')
            ->assertViewHas('stats', [
                'users' => 1,
                'blocked_users' => 0,
                'reviews' => 0,
                'hidden_reviews' => 0,
                'lists' => 0,
                'movies' => 0,
                'open_discussion_rooms' => 0,
                'hidden_discussion_messages' => 0,
            ])
            ->assertViewHas(
                'topRatedMovies',
                fn ($movies) => $movies->isEmpty()
            )
            ->assertViewHas(
                'mostReviewedMovies',
                fn ($movies) => $movies->isEmpty()
            );
    }

    public function test_totals_include_blocked_users_hidden_reviews_and_private_lists(): void
    {
        $admin = $this->createAdmin();

        $blocked = User::factory()->create();
        $blocked->is_blocked = true;
        $blocked->save();

        $first = Movie::factory()->create();
        Movie::factory()->create();

        $this->addReview($first, 4);
        $this->addReview($first, 1, true);

        $admin->movieLists()->create([
            'title' => 'Public list',
            'is_public' => true,
        ]);

        $admin->movieLists()->create([
            'title' => 'Private list',
            'is_public' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', [
                'users' => 4,
                'blocked_users' => 1,
                'reviews' => 2,
                'hidden_reviews' => 1,
                'lists' => 2,
                'movies' => 2,
                'open_discussion_rooms' => 0,
                'hidden_discussion_messages' => 0,
            ]);
    }

    public function test_top_rated_movies_use_visible_review_average(): void
    {
        $admin = $this->createAdmin();
        $highest = Movie::factory()->create();
        $middle = Movie::factory()->create();
        $lowest = Movie::factory()->create();

        $this->addReview($highest, 5);
        $this->addReview($highest, 1, true);

        $this->addReview($middle, 4);
        $this->addReview($middle, 2);

        $this->addReview($lowest, 2);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('topRatedMovies', function ($movies) use (
                $highest,
                $middle,
                $lowest
            ) {
                return $movies->pluck('id')->all() === [
                    $highest->id,
                    $middle->id,
                    $lowest->id,
                ]
                    && (float) $movies->first()->visible_reviews_avg_rating === 5.0
                    && (int) $movies->first()->visible_reviews_count === 1;
            });
    }

    public function test_most_reviewed_movies_use_visible_review_count(): void
    {
        $admin = $this->createAdmin();
        $most = Movie::factory()->create();
        $second = Movie::factory()->create();
        $third = Movie::factory()->create();

        foreach (range(1, 3) as $number) {
            $this->addReview($most, 2);
        }

        foreach (range(1, 2) as $number) {
            $this->addReview($second, 4);
        }

        $this->addReview($third, 5);

        foreach (range(1, 4) as $number) {
            $this->addReview($third, 5, true);
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas(
                'mostReviewedMovies',
                fn ($movies) => $movies->pluck('id')->all() === [
                    $most->id,
                    $second->id,
                    $third->id,
                ]
            );
    }

    public function test_movies_without_visible_reviews_are_excluded(): void
    {
        $admin = $this->createAdmin();

        Movie::factory()->create();

        $hiddenOnly = Movie::factory()->create();
        $visible = Movie::factory()->create();

        $this->addReview($hiddenOnly, 5, true);
        $this->addReview($visible, 3);

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        foreach (['topRatedMovies', 'mostReviewedMovies'] as $key) {
            $response->assertViewHas(
                $key,
                fn ($movies) => $movies->pluck('id')->all() === [$visible->id]
            );
        }
    }

    public function test_each_ranking_is_limited_to_five_movies(): void
    {
        $admin = $this->createAdmin();
        $movies = Movie::factory()->count(7)->create();

        foreach ($movies as $movie) {
            $this->addReview($movie, 4);
        }

        $expectedIds = $movies->take(5)->pluck('id')->all();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        foreach (['topRatedMovies', 'mostReviewedMovies'] as $key) {
            $response->assertViewHas(
                $key,
                fn ($ranked) => $ranked->pluck('id')->all() === $expectedIds
            );
        }
    }

    public function test_rating_ties_prefer_more_reviews(): void
    {
        $admin = $this->createAdmin();
        $singleReview = Movie::factory()->create();
        $twoReviews = Movie::factory()->create();

        $this->addReview($singleReview, 4);
        $this->addReview($twoReviews, 4);
        $this->addReview($twoReviews, 4);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas(
                'topRatedMovies',
                fn ($movies) => $movies->pluck('id')->all() === [
                    $twoReviews->id,
                    $singleReview->id,
                ]
            );
    }

    public function test_movie_titles_are_escaped(): void
    {
        $admin = $this->createAdmin();

        $movie = Movie::factory()->create([
            'title' => '<script>alert("movie")</script>',
        ]);

        $this->addReview($movie, 4);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<script>alert("movie")</script>')
            ->assertDontSee('<script>alert("movie")</script>', false);
    }
}
