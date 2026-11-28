<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** S3-32: light / dark / system theme and the accessibility basics on every layout. */
class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_member_follows_the_system_theme(): void
    {
        $member = User::factory()->create();

        $this->assertSame('system', $member->fresh()->theme);

        $this->actingAs($member)
            ->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('data-theme-account="system"', false)
            ->assertDontSee('data-theme="', false);
    }

    public function test_choosing_light_is_saved_and_rendered_before_any_script_runs(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->from('/watchlist')
            ->post(route('theme.update'), ['theme' => 'light'])
            ->assertRedirect('/watchlist');

        $this->assertSame('light', $member->fresh()->theme);

        $this->actingAs($member->fresh())
            ->get(route('watchlist.index'))
            ->assertSee('data-theme="light"', false)
            ->assertSee('value="light" checked', false);
    }

    public function test_the_switch_saves_without_reloading(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->postJson(route('theme.update'), ['theme' => 'dark'])
            ->assertNoContent();

        $this->assertSame('dark', $member->fresh()->theme);
    }

    public function test_an_unknown_theme_is_rejected(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->post(route('theme.update'), ['theme' => 'blue'])
            ->assertSessionHasErrors('theme');

        $this->assertSame('system', $member->fresh()->theme);
    }

    public function test_guests_cannot_save_a_theme_on_the_server(): void
    {
        $this->post(route('theme.update'), ['theme' => 'light'])
            ->assertRedirect(route('login'));
    }

    public function test_every_layout_has_a_skip_link_and_a_main_landmark(): void
    {
        $member = User::factory()->create();

        foreach (['/login', '/'] as $guestPage) {
            $this->get($guestPage)
                ->assertOk()
                ->assertSeeInOrder(['<body>', 'class="skip-link" href="#content"'], false)
                ->assertSee('id="content"', false)
                ->assertSee('class="theme-switcher"', false);
        }

        $this->actingAs($member)
            ->get(route('feed.index'))
            ->assertSeeInOrder(['<body>', 'class="skip-link" href="#content"', '<main class="page" id="content"'], false)
            ->assertSee('class="theme-switcher"', false);
    }

    public function test_the_theme_script_runs_in_the_head_before_the_stylesheet(): void
    {
        $this->get('/login')
            ->assertSeeInOrder(["localStorage.getItem('theme')", 'css/app.css'], false);
    }
}
