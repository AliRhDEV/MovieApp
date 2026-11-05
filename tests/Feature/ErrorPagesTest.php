<?php

namespace Tests\Feature;

use App\Models\MovieList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_shows_the_themed_404_page_to_a_guest(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee(route('login'), false)
            // The member navigation needs a signed-in user, so it is not shown.
            ->assertDontSee(route('logout'), false);
    }

    public function test_404_page_shows_the_navigation_to_a_signed_in_member(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('lists.show', 999999))
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Browse movies')
            ->assertSee(route('logout'), false);
    }

    public function test_private_list_shows_the_themed_403_page(): void
    {
        $list = MovieList::factory()->for(User::factory()->create(), 'user')->create(['is_public' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('lists.show', $list))
            ->assertForbidden()
            ->assertSee('You don’t have access to this')
            ->assertSee('Browse movies');
    }
}
