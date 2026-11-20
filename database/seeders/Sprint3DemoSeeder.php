<?php

namespace Database\Seeders;

use App\Models\DiscussionRoom;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Seeder;

class Sprint3DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'staging')) {
            return;
        }

        $users = collect(range(1, 4))->map(fn (int $number) => User::where('email', sprintf('demo-user-%02d@example.test', $number))->first());
        $admin = User::where('email', 'demo-admin@example.test')->first();
        $movies = Movie::whereIn('tmdb_id', [27205, 238, 157336])->get()->keyBy('tmdb_id');

        if ($users->contains(null) || ! $admin || $movies->count() !== 3) {
            $this->command?->warn('Sprint 3 demo needs the Sprint 2 demo users, admin and movies.');

            return;
        }

        $host = $users[0];
        $planning = $this->night($host, 'Friday Sci-Fi Night', [
            'description' => 'A sci-fi movie night with friends.',
            'starts_at' => now()->addWeeks(2),
        ]);
        foreach ([1 => 'accepted', 2 => 'pending', 3 => 'declined'] as $index => $response) {
            $planning->participants()->firstOrCreate(['user_id' => $users[$index]->id], [
                'invited_by' => $host->id,
                'response' => $response,
                'responded_at' => $response === 'pending' ? null : now(),
            ]);
        }
        $planning->participants()->firstOrCreate(['user_id' => $host->id], ['response' => 'accepted', 'responded_at' => now()]);

        $voting = $this->night($host, 'Classics Vote', [
            'description' => 'Help pick our next movie.',
            'starts_at' => now()->addWeeks(3),
            'status' => 'voting',
            'voting_closes_at' => now()->addDays(3),
        ]);
        $voters = [
            $voting->participants()->firstOrCreate(['user_id' => $host->id], ['response' => 'accepted', 'responded_at' => now()]),
            $voting->participants()->firstOrCreate(['user_id' => $users[1]->id], [
                'response' => 'accepted', 'responded_at' => now(), 'invited_by' => $host->id,
            ]),
        ];
        foreach ([27205, 238, 157336] as $tmdbId) {
            $candidates[$tmdbId] = $voting->candidates()->firstOrCreate(['movie_id' => $movies[$tmdbId]->id], ['proposed_by' => $host->id]);
        }
        $voters[0]->vote()->firstOrCreate([], ['movie_night_candidate_id' => $candidates[27205]->id]);
        $voters[1]->vote()->firstOrCreate([], ['movie_night_candidate_id' => $candidates[157336]->id]);

        $this->night($host, 'Old classics', [
            'description' => 'An older plan we had to cancel.',
            'starts_at' => now()->subDays(4),
            'status' => 'cancelled',
            'cancelled_at' => now()->subDays(5),
        ]);

        $roomData = [
            ['Inception: the ending explained', 27205, true, [$users[0], $users[1]], 5],
            ['Interstellar science talk', 157336, true, [$users[1], $users[2]], 5],
            ['Group 5 private room', null, false, $users->all(), 5],
        ];
        foreach ($roomData as [$name, $tmdbId, $isPublic, $authors, $messages]) {
            $room = DiscussionRoom::firstOrCreate(['name' => $name], [
                'created_by' => $host->id,
                'movie_id' => $tmdbId ? $movies[$tmdbId]->id : null,
                'is_public' => $isPublic,
            ]);
            if (! $isPublic) {
                $room->members()->syncWithoutDetaching($users->pluck('id')->all());
            }
            for ($index = 1; $index <= $messages; $index++) {
                $author = $authors[($index - 1) % count($authors)];
                $hidden = ! $isPublic && $index === 5;
                $author->discussionMessages()->firstOrCreate([
                    'discussion_room_id' => $room->id,
                    'body' => $hidden ? 'You are all idiots' : "{$name} - message {$index}",
                ], [
                    'is_hidden' => $hidden,
                    'hidden_by' => $hidden ? $admin->id : null,
                    'hidden_at' => $hidden ? now() : null,
                ]);
            }
            $room->update(['last_message_at' => $room->messages()->max('created_at')]);
        }

        $genres = Genre::whereIn('tmdb_id', [18, 878, 28])->get()->pluck('id')->all();
        $people = Person::whereIn('tmdb_id', [1700000002, 1700000003])->get()->pluck('id')->all();
        foreach ($users as $user) {
            $user->favoriteGenres()->syncWithoutDetaching($genres);
            $user->favoritePeople()->syncWithoutDetaching($people);
        }
    }

    private function night(User $host, string $title, array $attributes): MovieNight
    {
        return $host->hostedMovieNights()->firstOrCreate(['title' => $title], $attributes);
    }
}
