<?php

namespace Database\Factories;

use App\Models\CalendarSyncEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CalendarSyncEvent> */
class CalendarSyncEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'movie_id' => null,
            'movie_night_id' => null,
            'provider' => 'demo',
            'external_event_id' => null,
            'starts_at' => fake()->dateTimeBetween('+1 day', '+1 month'),
        ];
    }
}
