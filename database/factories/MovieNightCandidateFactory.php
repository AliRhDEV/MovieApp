<?php

namespace Database\Factories;

use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\MovieNightCandidate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MovieNightCandidate> */
class MovieNightCandidateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'movie_night_id' => MovieNight::factory(),
            'movie_id' => Movie::factory(),
            'proposed_by' => User::factory(),
        ];
    }
}
