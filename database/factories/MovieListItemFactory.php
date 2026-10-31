<?php

namespace Database\Factories;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\MovieListItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MovieListItem> */
class MovieListItemFactory extends Factory
{
    public function definition(): array
    {
        return ['movie_list_id' => MovieList::factory(), 'movie_id' => Movie::factory()];
    }
}
