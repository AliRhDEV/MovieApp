<?php

namespace Database\Factories;

use App\Models\Movie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Movie> */
class MovieFactory extends Factory
{
    public function definition(): array
    {
        return [
            // High synthetic IDs keep local test records separate from TMDB imports.
            'tmdb_id' => fake()->unique()->numberBetween(1900000000, 1999999999),
            'title' => fake()->sentence(3),
            'overview' => fake()->paragraph(),
            'release_date' => fake()->dateTimeBetween('-20 years', 'now')->format('Y-m-d'),
            'runtime' => fake()->numberBetween(75, 180),
            'poster_path' => null,
            'tmdb_vote_average' => fake()->randomFloat(1, 0, 10),
        ];
    }
}
