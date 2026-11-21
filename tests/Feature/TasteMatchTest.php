<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Review;
use App\Models\User;
use App\Models\WatchHistory;
use App\Services\TasteMatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TasteMatchTest extends TestCase
{
    use RefreshDatabase;

    private function reviewed(User $user, Movie $movie, int $rating, bool $hidden = false): void
    {
        Review::factory()->for($user)->for($movie)->create([
            'rating' => $rating,
            'is_hidden' => $hidden,
        ]);
    }

    public function test_profile_shows_example_match_and_only_shared_movie_lists(): void
    {
        $viewer = User::factory()->create();
        $member = User::factory()->create();
        $sf = Genre::factory()->create();
        $drama = Genre::factory()->create();
        $thriller = Genre::factory()->create();
        $viewer->favoriteGenres()->attach([$sf->id, $drama->id]);
        $member->favoriteGenres()->attach([$sf->id, $thriller->id]);

        $inception = Movie::factory()->create(['title' => 'Inception']);
        $matrix = Movie::factory()->create(['title' => 'The Matrix']);
        $titanic = Movie::factory()->create(['title' => 'Titanic']);
        foreach ([
            [$inception, 5, 5],
            [$matrix, 4, 5],
            [$titanic, 2, 4],
        ] as [$movie, $mine, $theirs]) {
            $this->reviewed($viewer, $movie, $mine);
            $this->reviewed($member, $movie, $theirs);
        }

        $watched = [$inception, $matrix, $titanic,
            Movie::factory()->create(['title' => 'History is private A']),
            Movie::factory()->create(['title' => 'History is private B'])];
        foreach ($watched as $index => $movie) {
            WatchHistory::factory()->for($member)->for($movie)->create();
            if ($index < 2) {
                WatchHistory::factory()->for($viewer)->for($movie)->create();
            }
        }

        $this->actingAs($viewer)->get(route('users.show', $member))
            ->assertOk()->assertSee('Taste match:')->assertSee('59%')
            ->assertSee('Movies you both loved')
            ->assertDontSee('Where you disagree')
            ->assertSee('Inception')->assertSee('The Matrix')
            ->assertDontSee('History is private A')
            ->assertDontSee('History is private B');

        $this->actingAs($member)->get(route('users.show', $viewer))
            ->assertOk()->assertSee('59%');
    }

    public function test_disagreement_list_requires_a_rating_difference_of_three(): void
    {
        $viewer = User::factory()->create();
        $member = User::factory()->create();
        $strong = Movie::factory()->create(['title' => 'Strong disagreement']);
        $mild = Movie::factory()->create(['title' => 'Mild disagreement']);
        $this->reviewed($viewer, $strong, 1);
        $this->reviewed($member, $strong, 4);
        $this->reviewed($viewer, $mild, 2);
        $this->reviewed($member, $mild, 4);

        $match = app(TasteMatchService::class)->between($viewer, $member);
        $this->assertSame(['Strong disagreement'], array_column($match['disagree'], 'title'));

        $this->actingAs($viewer)->get(route('users.show', $member))
            ->assertOk()
            ->assertSee('Where you disagree');
    }

    public function test_hidden_reviews_privacy_and_no_data(): void
    {
        $viewer = User::factory()->create();
        $member = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'Hidden shared movie']);
        $this->reviewed($viewer, $movie, 5);
        $this->reviewed($member, $movie, 5, true);

        $this->actingAs($viewer)->get(route('users.show', $member))
            ->assertSee('Not enough data yet')
            ->assertDontSee('Hidden shared movie');

        $member->update(['show_activity' => false]);
        $this->actingAs($viewer)->get(route('users.show', $member))
            ->assertDontSee('Taste match')
            ->assertDontSee('Not enough data yet');

        $member->update(['is_profile_public' => false, 'show_activity' => true]);
        $this->actingAs($viewer)->get(route('users.show', $member))
            ->assertSee('This profile is private')
            ->assertDontSee('Taste match');

        $this->actingAs($member)->get(route('users.show', $member))
            ->assertDontSee('Taste match');
    }

    public function test_pair_cache_and_query_budget(): void
    {
        $viewer = User::factory()->create();
        $member = User::factory()->create();
        $genre = Genre::factory()->create();
        $viewer->favoriteGenres()->attach($genre);
        $member->favoriteGenres()->attach($genre);
        $service = app(TasteMatchService::class);
        Cache::flush();

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->assertSame(100, $service->between($viewer, $member)['percent']);
        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));

        $member->favoriteGenres()->detach();
        DB::flushQueryLog();
        $this->assertSame(100, $service->between($member, $viewer)['percent']);
        $this->assertCount(0, DB::getQueryLog());

        Cache::forget("taste:{$viewer->id}:{$member->id}");
        $this->assertSame(0, $service->between($viewer, $member)['percent']);
        DB::disableQueryLog();
    }
}
