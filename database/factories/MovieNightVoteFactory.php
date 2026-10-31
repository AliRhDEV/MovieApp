<?php

namespace Database\Factories;

use App\Models\MovieNightCandidate;
use App\Models\MovieNightParticipant;
use App\Models\MovieNightVote;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MovieNightVote> */
class MovieNightVoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'movie_night_participant_id' => MovieNightParticipant::factory(),
            'movie_night_candidate_id' => function (array $attributes) {
                $participant = MovieNightParticipant::findOrFail($attributes['movie_night_participant_id']);

                return MovieNightCandidate::factory()->create([
                    'movie_night_id' => $participant->movie_night_id,
                ])->id;
            },
        ];
    }
}
