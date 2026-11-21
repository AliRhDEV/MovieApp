<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeding_creates_only_roles_and_can_run_twice(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(
            ['admin', 'user'],
            Role::orderBy('name')->pluck('name')->all()
        );

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('movies', 0);
        $this->assertDatabaseCount('reviews', 0);
        $this->assertDatabaseCount('movie_nights', 0);
        $this->assertDatabaseCount('discussion_rooms', 0);
    }
}
