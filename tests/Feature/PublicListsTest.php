<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicListsTest extends TestCase
{
    use RefreshDatabase;

    private function listFor(User $owner, string $title, bool $public): MovieList
    {
        return MovieList::factory()->for($owner, 'user')->create(['title' => $title, 'is_public' => $public]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('lists.public'))->assertRedirect(route('login'));
    }

    public function test_public_scope_returns_only_public_lists(): void
    {
        $owner = User::factory()->create();
        $public = $this->listFor($owner, 'Shared', public: true);
        $this->listFor($owner, 'Secret', public: false);

        $this->assertSame([$public->id], MovieList::public()->pluck('id')->all());
    }

    public function test_page_shows_public_lists_with_owner_movie_count_and_link(): void
    {
        $owner = User::factory()->create(['name' => 'Ali Rahal']);
        $list = $this->listFor($owner, 'Best of 2010', public: true);
        $list->movies()->attach(Movie::factory()->count(3)->create());

        $this->actingAs(User::factory()->create())
            ->get(route('lists.public'))
            ->assertOk()
            ->assertSee('Best of 2010')
            ->assertSee('Ali Rahal')
            ->assertSee('3 movies')
            ->assertSee(route('lists.show', $list), false)
            ->assertSee(route('users.show', $owner), false);
    }

    public function test_private_lists_never_appear(): void
    {
        $owner = User::factory()->create();
        $this->listFor($owner, 'Visible Picks', public: true);
        $this->listFor($owner, 'Hidden Picks', public: false);

        // Not even for the owner: this page is only for shared lists.
        $this->actingAs($owner)
            ->get(route('lists.public'))
            ->assertOk()
            ->assertSee('Visible Picks')
            ->assertDontSee('Hidden Picks');
    }

    public function test_guessing_a_private_list_url_returns_403(): void
    {
        $private = $this->listFor(User::factory()->create(), 'Hidden Picks', public: false);

        $this->actingAs(User::factory()->create())
            ->get(route('lists.show', $private))
            ->assertForbidden();
    }

    public function test_lists_of_blocked_members_are_hidden(): void
    {
        $blocked = User::factory()->create(['is_blocked' => true]);
        $this->listFor($blocked, 'Blocked Member List', public: true);

        $this->actingAs(User::factory()->create())
            ->get(route('lists.public'))
            ->assertOk()
            ->assertDontSee('Blocked Member List');
    }

    public function test_lists_can_be_searched_by_title(): void
    {
        $owner = User::factory()->create();
        $this->listFor($owner, 'Horror Night', public: true);
        $this->listFor($owner, 'Family Comedy', public: true);
        $this->listFor($owner, 'Horror Secret', public: false);

        $this->actingAs(User::factory()->create())
            ->get(route('lists.public', ['search' => 'horror']))
            ->assertOk()
            ->assertSee('Horror Night')
            ->assertDontSee('Family Comedy')
            ->assertDontSee('Horror Secret');
    }

    public function test_empty_states_are_friendly(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('lists.public'))
            ->assertOk()
            ->assertSee('No public lists yet.');

        $this->actingAs($user)->get(route('lists.public', ['search' => 'nothing']))
            ->assertOk()
            ->assertSee('No public lists match');
    }

    public function test_page_is_paginated_and_keeps_the_search(): void
    {
        $owner = User::factory()->create();
        for ($i = 1; $i <= 13; $i++) {
            $this->listFor($owner, "Action List {$i}", public: true);
        }

        $response = $this->actingAs(User::factory()->create())
            ->get(route('lists.public', ['search' => 'Action']))
            ->assertOk();

        $html = html_entity_decode($response->getContent());
        $this->assertStringContainsString('search=Action', $html);
        $this->assertStringContainsString('page=2', $html);
    }

    public function test_list_text_is_escaped(): void
    {
        $this->listFor(User::factory()->create(), '<b>bold</b>', public: true);

        $this->actingAs(User::factory()->create())
            ->get(route('lists.public'))
            ->assertOk()
            ->assertSee('&lt;b&gt;bold&lt;/b&gt;', false)
            ->assertDontSee('<b>bold</b>', false);
    }

    public function test_navigation_links_to_public_lists(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('lists.index'))
            ->assertSee(route('lists.public'), false);
    }
}
