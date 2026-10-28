<?php

namespace Database\Factories;

use App\Models\MovieList;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MovieList> */
class MovieListFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'is_public' => fake()->boolean(),
        ];
    }
}
