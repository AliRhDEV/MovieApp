<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Models\WatchHistory;
use App\Models\WatchlistItem;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $userRole = Role::firstOrCreate(['name' => 'user']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        // Only local and test databases receive demonstration accounts and movies.
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $users = User::factory()->count(6)->for($userRole, 'role')->create();

        User::factory()->for($adminRole, 'role')->create([
            'name' => 'Demo Admin',
            'email' => 'demo-admin@example.test',
        ]);

        $genres = collect([
            'Demo Action',
            'Demo Comedy',
            'Demo Drama',
            'Demo Thriller',
            'Demo Science Fiction',
            'Demo Documentary',
        ])->map(fn (string $name) => Genre::factory()->create(['name' => $name]));

        $movies = collect(range(1, 10))->map(fn (int $number) => Movie::factory()->create([
            'title' => sprintf('Demo Movie %02d', $number),
        ]));

        foreach ($movies as $movieIndex => $movie) {
            $movie->genres()->attach([
                $genres[$movieIndex % $genres->count()]->id,
                $genres[($movieIndex + 1) % $genres->count()]->id,
            ]);

            for ($offset = 0; $offset < 3; $offset++) {
                $reviewer = $users[($movieIndex + $offset) % $users->count()];

                Review::factory()->for($reviewer, 'user')->for($movie, 'movie')->create();
            }
        }

        foreach ($users as $userIndex => $user) {
            for ($offset = 0; $offset < 3; $offset++) {
                $movie = $movies[($userIndex + $offset) % $movies->count()];
                WatchlistItem::factory()->for($user, 'user')->for($movie, 'movie')->create();
            }

            for ($offset = 3; $offset < 5; $offset++) {
                $movie = $movies[($userIndex + $offset) % $movies->count()];
                WatchHistory::factory()->for($user, 'user')->for($movie, 'movie')->create();
            }
        }

        $this->call(ExpandedDemoSeeder::class);
    }
}
