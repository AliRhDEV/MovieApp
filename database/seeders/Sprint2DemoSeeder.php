<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieList;
use App\Models\Review;
use App\Models\ReviewLike;
use App\Models\Role;
use App\Models\User;
use App\Models\WatchHistory;
use App\Models\WatchlistItem;
use App\Services\MovieApiService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Sprint2DemoSeeder extends Seeder
{
    /** Run on a fresh database or add the same demo records to an existing one. */
    public function run(): void
    {
        $userRole = Role::firstOrCreate(['name' => 'user']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        if (! app()->environment('local', 'testing', 'staging')) {
            return;
        }

        if (! User::where('email', 'demo-admin@example.test')->exists()) {
            User::factory()->for($adminRole, 'role')->create([
                'name' => 'Demo Admin', 'email' => 'demo-admin@example.test',
            ]);
        }

        $users = collect(range(1, 8))->map(function (int $number) use ($userRole) {
            $email = sprintf('demo-user-%02d@example.test', $number);

            return User::where('email', $email)->first()
                ?? User::factory()->for($userRole, 'role')->create([
                    'name' => sprintf('Demo User %02d', $number), 'email' => $email,
                ]);
        });

        if (! User::where('email', 'demo-blocked@example.test')->exists()) {
            User::factory()->for($userRole, 'role')->create([
                'name' => 'Demo Blocked User',
                'email' => 'demo-blocked@example.test',
                'is_blocked' => true,
            ]);
        }

        $genres = collect([
            28 => 'Action', 12 => 'Adventure', 18 => 'Drama',
            878 => 'Science Fiction', 53 => 'Thriller', 35 => 'Comedy',
        ])->mapWithKeys(fn (string $name, int $id) => [
            $id => Genre::firstOrCreate(['tmdb_id' => $id], ['name' => $name]),
        ]);

        // Real TMDB movie IDs. Metadata is local demo data; the movie API supplies live details.
        $catalog = [
            [550, 'Fight Club', '1999-10-15', 139, [18, 53], 'An office worker finds an unexpected escape in an underground club.'],
            [27205, 'Inception', '2010-07-16', 148, [28, 878], 'A team enters dreams to plant an idea.'],
            [155, 'The Dark Knight', '2008-07-18', 152, [28, 18], 'Batman faces a criminal who challenges Gotham.'],
            [238, 'The Godfather', '1972-03-24', 175, [18, 53], 'A family business pulls a reluctant son into power.'],
            [680, 'Pulp Fiction', '1994-10-14', 154, [18, 53], 'Connected stories follow criminals in Los Angeles.'],
            [13, 'Forrest Gump', '1994-07-06', 142, [18, 35], 'One man witnesses decades of American life.'],
            [603, 'The Matrix', '1999-03-31', 136, [28, 878], 'A hacker discovers the nature of his reality.'],
            [157336, 'Interstellar', '2014-11-07', 169, [18, 878], 'Explorers travel beyond Earth to find a new home.'],
            [597, 'Titanic', '1997-12-19', 194, [18, 53], 'Two passengers meet aboard an ocean liner.'],
            [98, 'Gladiator', '2000-05-05', 155, [28, 18], 'A former general fights for justice in Rome.'],
            [105, 'Back to the Future', '1985-07-03', 116, [35, 878], 'A teenager travels into his parents’ past.'],
            [120, 'The Fellowship of the Ring', '2001-12-19', 179, [12, 18], 'A group begins a dangerous journey with a powerful ring.'],
            [121, 'The Two Towers', '2002-12-18', 179, [12, 28], 'The fellowship struggles against growing forces.'],
            [122, 'The Return of the King', '2003-12-17', 201, [12, 28], 'The final battle decides the fate of Middle-earth.'],
            [11, 'Star Wars', '1977-05-25', 121, [12, 878], 'A young pilot joins a rebellion in a distant galaxy.'],
            [1891, 'The Empire Strikes Back', '1980-05-21', 124, [12, 878], 'Rebels face a powerful empire as a hero trains.'],
            [1892, 'Return of the Jedi', '1983-05-25', 131, [12, 878], 'The rebellion makes a final stand.'],
            [24428, 'The Avengers', '2012-05-04', 143, [28, 878], 'A team of heroes unites against an invasion.'],
            [299534, 'Avengers: Endgame', '2019-04-26', 181, [28, 878], 'The surviving heroes try to undo a devastating loss.'],
            [284054, 'Black Panther', '2018-02-16', 134, [28, 878], 'A new king must protect his nation and its future.'],
        ];

        $movies = collect($catalog)->map(function (array $data) use ($genres) {
            [$tmdbId, $title, $releaseDate, $runtime, $genreIds, $overview] = $data;
            $movie = Movie::firstOrCreate(['tmdb_id' => $tmdbId], [
                'title' => $title,
                'overview' => $overview,
                'release_date' => $releaseDate,
                'runtime' => $runtime,
            ]);
            $movie->genres()->syncWithoutDetaching(
                array_map(fn (int $id) => $genres[$id]->id, $genreIds)
            );

            return $movie;
        });

        // Fill missing posters on both fresh and previously seeded local databases.
        // The CI/test seeder remains offline; local demos use the configured TMDB token.
        if (app()->environment('local') && filled(config('services.tmdb.token'))) {
            $movieApi = app(MovieApiService::class);

            foreach ($movies as $movie) {
                if ($movie->poster_path !== null) {
                    continue;
                }

                $posterPath = $movieApi->getMovieDetails($movie->tmdb_id)['poster_path'] ?? null;

                if (is_string($posterPath) && $posterPath !== '') {
                    $movie->update(['poster_path' => $posterPath]);
                }
            }
        }

        foreach ($movies as $movieIndex => $movie) {
            for ($offset = 0; $offset < 3; $offset++) {
                $reviewer = $users[($movieIndex + $offset) % $users->count()];
                if (! Review::where('user_id', $reviewer->id)->where('movie_id', $movie->id)->exists()) {
                    Review::factory()->for($reviewer, 'user')->for($movie, 'movie')->create([
                        'rating' => 3 + (($movieIndex + $offset) % 3),
                        'body' => 'I enjoyed watching '.$movie->title.'.',
                    ]);
                }
            }
        }

        foreach ($users as $index => $user) {
            for ($offset = 0; $offset < 4; $offset++) {
                $movie = $movies[($index * 2 + $offset) % $movies->count()];
                if (! $user->watchlistItems()->where('movie_id', $movie->id)->exists()) {
                    WatchlistItem::factory()->for($user, 'user')->for($movie, 'movie')->create([
                        'watched_at' => $offset === 0 ? now()->subDays($index + 1) : null,
                    ]);
                }
            }

            $watched = $movies[($index * 2) % $movies->count()];
            if (! $user->watchHistory()->where('movie_id', $watched->id)->exists()) {
                WatchHistory::factory()->for($user, 'user')->for($watched, 'movie')->create();
            }

            foreach ([true, false] as $isPublic) {
                $title = $isPublic ? 'Public Favorites' : 'Private Watch Later';
                $list = $user->movieLists()->where('title', $title)->first()
                    ?? MovieList::factory()->for($user, 'user')->create([
                        'title' => $title, 'is_public' => $isPublic,
                    ]);
                $list->movies()->syncWithoutDetaching([
                    $movies[($index + ($isPublic ? 0 : 2)) % $movies->count()]->id,
                    $movies[($index + ($isPublic ? 1 : 3)) % $movies->count()]->id,
                ]);
            }

            $user->following()->syncWithoutDetaching([$users[($index + 1) % $users->count()]->id]);
        }

        $this->call(ExpandedDemoSeeder::class);

        foreach ($movies as $movieIndex => $movie) {
            $review = $movie->reviews()->where('user_id', $users[$movieIndex % $users->count()]->id)->firstOrFail();
            $liker = $users[($movieIndex + 1) % $users->count()];
            if (! $liker->reviewLikes()->where('review_id', $review->id)->exists()) {
                ReviewLike::factory()->for($liker, 'user')->for($review, 'review')->create();
            }
        }

        $recipient = $users[0];
        $notification = [
            'notifiable_type' => $recipient->getMorphClass(),
            'notifiable_id' => $recipient->id,
            'type' => 'demo.follow',
        ];
        if (! DB::table('notifications')->where($notification)->exists()) {
            DB::table('notifications')->insert($notification + [
                'id' => (string) Str::uuid(),
                'data' => json_encode(['message' => 'Someone followed your profile.']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
