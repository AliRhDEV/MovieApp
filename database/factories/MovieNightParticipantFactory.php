<?php

namespace Database\Factories;

use App\Models\MovieNight;
use App\Models\MovieNightParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MovieNightParticipant> */
class MovieNightParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'movie_night_id' => MovieNight::factory(),
            'user_id' => User::factory(),
            'response' => 'pending',
            'responded_at' => null,
        ];
    }
}
