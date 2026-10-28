<?php

namespace Database\Factories;

use App\Models\DiscussionRoom;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DiscussionRoom> */
class DiscussionRoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'created_by' => User::factory(),
            'movie_id' => null,
            'name' => fake()->sentence(3),
            'is_public' => true,
        ];
    }
}
