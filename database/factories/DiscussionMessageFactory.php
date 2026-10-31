<?php

namespace Database\Factories;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DiscussionMessage> */
class DiscussionMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'discussion_room_id' => DiscussionRoom::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
