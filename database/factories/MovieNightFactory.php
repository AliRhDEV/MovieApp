<?php

namespace Database\Factories;

use App\Models\MovieNight;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MovieNight> */
class MovieNightFactory extends Factory
{
    public function definition(): array
    {
        return [
            'host_user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'starts_at' => fake()->dateTimeBetween('+1 day', '+2 weeks'),
            'location' => fake()->city(),
            'meeting_url' => null,
            'selected_movie_id' => null,
            'status' => 'planning',
        ];
    }

    public function planning(): static
    {
        return $this->state(fn () => ['status' => 'planning', 'selected_movie_id' => null, 'cancelled_at' => null]);
    }

    public function voting(): static
    {
        return $this->state(fn () => ['status' => 'voting', 'selected_movie_id' => null, 'cancelled_at' => null, 'voting_closes_at' => now()->addDays(3)]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled', 'cancelled_at' => now()]);
    }
}
