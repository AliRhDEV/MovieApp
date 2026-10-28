<?php

namespace Database\Seeders;

use App\Models\DiscussionRoom;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieCredit;
use App\Models\MovieList;
use App\Models\MovieNight;
use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Seeder;

class ExpandedDemoSeeder extends Seeder
{
    /**
     * Add repeatable demonstration data to the new tables, without resetting the database.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $users = User::whereHas('role', fn ($query) => $query->where('name', 'user'))
            ->orderBy('id')->take(3)->get();
        $movies = Movie::where('title', 'like', 'Demo Movie %')->orderBy('id')->take(3)->get();
        $genres = Genre::where('name', 'like', 'Demo %')->orderBy('id')->take(2)->get();

        // The original DatabaseSeeder provides these records on a fresh local setup.
        if ($users->count() < 3 || $movies->count() < 3 || $genres->count() < 2) {
            $this->command?->warn('Expanded demo data needs three users, three demo movies and two demo genres.');
            return;
        }

        $people = collect([
            [1700000001, 'Demo Director'],
            [1700000002, 'Demo Actor One'],
            [1700000003, 'Demo Actor Two'],
        ])->map(fn (array $data) => Person::where('tmdb_id', $data[0])->first()
            ?? Person::factory()->create(['tmdb_id' => $data[0], 'name' => $data[1]]));

        foreach ($movies as $movie) {
            foreach ($people as $index => $person) {
                $type = $index === 0 ? 'director' : 'actor';
                if (! $movie->credits()->where('person_id', $person->id)
                    ->where('credit_type', $type)->exists()) {
                    MovieCredit::factory()->for($movie, 'movie')->for($person, 'person')->create([
                        'credit_type' => $type,
                        'character_name' => $type === 'actor' ? 'Demo Character '.$index : null,
                        'cast_order' => $type === 'actor' ? $index - 1 : null,
                        'tmdb_credit_id' => 'demo-'.$movie->id.'-'.$person->id.'-'.$type,
                    ]);
                }
            }
        }

        foreach ($users as $index => $user) {
            $user->favoriteGenres()->syncWithoutDetaching($genres->pluck('id')->all());
            $user->favoritePeople()->syncWithoutDetaching([$people[($index % 2) + 1]->id]);

            // 'demo' is a local placeholder, not a real OAuth login.
            $user->socialAccounts()->firstOrCreate(
                ['provider' => 'demo'],
                ['provider_user_id' => 'demo-user-'.$user->id]
            );

            $list = $user->movieLists()->where('title', 'Demo Picks')->first()
                ?? MovieList::factory()->for($user, 'user')->create([
                    'title' => 'Demo Picks',
                    'description' => 'Sample public movie list',
                    'is_public' => true,
                ]);
            $list->movies()->syncWithoutDetaching([
                $movies[$index % 3]->id,
                $movies[($index + 1) % 3]->id,
            ]);

            $user->following()->syncWithoutDetaching([$users[($index + 1) % 3]->id]);
        }

        $night = $users[0]->hostedMovieNights()->where('title', 'Demo Movie Night')->first()
            ?? MovieNight::factory()->for($users[0], 'host')->create([
                'title' => 'Demo Movie Night',
                'location' => 'Demo cinema',
            ]);

        $candidates = collect([$movies[0], $movies[1]])->map(
            fn (Movie $movie) => $night->candidates()->firstOrCreate(
                ['movie_id' => $movie->id],
                ['proposed_by' => $users[0]->id]
            )
        );

        foreach ($users as $index => $user) {
            $participant = $night->participants()->firstOrCreate(
                ['user_id' => $user->id],
                ['response' => 'accepted', 'responded_at' => now()]
            );
            $participant->vote()->firstOrCreate([], [
                'movie_night_candidate_id' => $candidates[$index === 2 ? 1 : 0]->id,
            ]);
        }

        if ($night->selected_movie_id === null) {
            $night->update(['selected_movie_id' => $movies[0]->id, 'status' => 'confirmed']);
        }

        $room = DiscussionRoom::where('name', 'Demo Movie Discussion')
            ->where('movie_id', $movies[0]->id)->first()
            ?? DiscussionRoom::factory()->for($users[0], 'creator')->create([
                'movie_id' => $movies[0]->id,
                'name' => 'Demo Movie Discussion',
                'is_public' => true,
            ]);

        foreach ($users as $index => $user) {
            $user->discussionMessages()->firstOrCreate([
                'discussion_room_id' => $room->id,
                'body' => 'Demo discussion message '.($index + 1),
            ]);
        }

        // Provider ID stays null until a real external calendar call succeeds.
        $users[0]->calendarSyncEvents()->firstOrCreate(
            ['provider' => 'demo', 'movie_night_id' => $night->id],
            ['movie_id' => null, 'external_event_id' => null, 'starts_at' => $night->starts_at]
        );
    }
}
