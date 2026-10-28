<?php

namespace Database\Factories;

use App\Models\Movie;
use App\Models\MovieCredit;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MovieCredit> */
class MovieCreditFactory extends Factory
{
    public function definition(): array
    {
        return [
            'movie_id' => Movie::factory(),
            'person_id' => Person::factory(),
            'credit_type' => 'actor',
            'character_name' => fake()->firstName(),
            'cast_order' => fake()->numberBetween(0, 10),
            'tmdb_credit_id' => fake()->unique()->uuid(),
        ];
    }
}
