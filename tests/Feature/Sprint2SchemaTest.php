<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Sprint2SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_sprint2_fields_and_relations_work(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['avatar', 'is_blocked', 'provider', 'provider_id']));
        $this->assertTrue(Schema::hasColumns('reviews', ['rating', 'body', 'is_hidden']));
        $this->assertTrue(Schema::hasColumn('watchlist_items', 'watched_at'));
        $this->assertTrue(Schema::hasTable('notifications'));

        $user = User::factory()->create(['password' => null, 'provider' => 'google', 'provider_id' => 'google-123']);
        $other = User::factory()->create();
        $movie = Movie::factory()->create();
        $review = $user->reviews()->create(['movie_id' => $movie->id, 'rating' => 4]);
        $user->reviewLikes()->create(['review_id' => $review->id]);
        $user->watchlistItems()->create(['movie_id' => $movie->id])->update(['watched_at' => now()]);
        $user->following()->attach($other);

        $list = $user->movieLists()->create(['title' => 'Favorites']);
        $list->movies()->attach($movie);

        $this->assertNull($user->fresh()->password);
        $this->assertSame($movie->id, $review->movie->id);
        $this->assertTrue($review->likes->first()->user->is($user));
        $this->assertTrue($review->likedByUsers->first()->is($user));
        $this->assertNotNull($user->fresh()->watchlistItems->first()->watched_at);
        $this->assertNotNull($user->fresh()->watchlistMovies->first()->pivot->watched_at);
        $this->assertTrue($other->followers->first()->is($user));
        $this->assertTrue($list->movies->first()->is($movie));
    }

    public function test_database_rejects_duplicate_pairs_and_self_follows(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $movie = Movie::factory()->create();
        $review = $user->reviews()->create(['movie_id' => $movie->id, 'rating' => 4]);
        $list = $user->movieLists()->create(['title' => 'Favorites']);
        $user->watchlistItems()->create(['movie_id' => $movie->id]);
        $list->movies()->attach($movie);
        $user->following()->attach($other);
        $user->reviewLikes()->create(['review_id' => $review->id]);

        $this->assertRejected(fn () => DB::table('reviews')->insert([
            'user_id' => $user->id, 'movie_id' => $movie->id, 'rating' => 3,
        ]));
        $this->assertRejected(fn () => DB::table('watchlist_items')->insert([
            'user_id' => $user->id, 'movie_id' => $movie->id,
        ]));
        $this->assertRejected(fn () => DB::table('movie_list_items')->insert([
            'movie_list_id' => $list->id, 'movie_id' => $movie->id,
        ]));
        $this->assertRejected(fn () => DB::table('user_follows')->insert([
            'follower_id' => $user->id, 'following_id' => $other->id,
        ]));
        $this->assertRejected(fn () => DB::table('user_follows')->insert([
            'follower_id' => $user->id, 'following_id' => $user->id,
        ]));
        $this->assertRejected(fn () => DB::table('review_likes')->insert([
            'user_id' => $user->id, 'review_id' => $review->id,
        ]));
    }

    private function assertRejected(callable $insert): void
    {
        try {
            $insert();
            $this->fail('The database accepted an invalid row.');
        } catch (QueryException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }
    }
}
