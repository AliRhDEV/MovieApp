<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** S4-18: empty states, shared flash messages, page titles and the PR checklist. */
class EmptyStatesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string, string}> page, empty-state title, route of the next step */
    public static function listPages(): array
    {
        return [
            'watchlist' => ['watchlist.index', 'Your watchlist is empty.', 'movies.index'],
            'history' => ['history.index', 'You have not watched anything yet.', 'watchlist.index'],
            'my lists' => ['lists.index', 'You have no lists yet.', 'lists.create'],
            'public lists' => ['lists.public', 'No public lists yet.', 'lists.create'],
            'feed' => ['feed.index', 'Your feed is empty', 'users.suggestions'],
            'movie nights' => ['movie-nights.index', 'You are not hosting any movie night yet.', 'movie-nights.create'],
            'discussions' => ['discussions.index', 'You have not joined any discussion yet.', 'movies.index'],
            'notifications' => ['notifications.index', 'No notifications yet.', 'users.suggestions'],
        ];
    }

    #[DataProvider('listPages')]
    public function test_a_new_member_sees_an_empty_state_with_a_working_action(string $page, string $title, string $next): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route($page))
            ->assertOk()
            ->assertSee($title)
            ->assertSee('class="btn btn-primary empty-action" href="'.route($next).'"', false);

        $this->actingAs($member)->get(route($next))->assertOk();
    }

    #[DataProvider('listPages')]
    public function test_page_titles_follow_the_pattern(string $page): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route($page))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<title>[^<]+ · MovieApplication<\/title>/u', $html);
    }

    public function test_guest_pages_follow_the_title_pattern(): void
    {
        foreach (['login', 'register', 'password.request'] as $page) {
            $html = $this->get(route($page))->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/<title>[^<]+ · MovieApplication<\/title>/u', $html);
        }
    }

    public function test_a_flash_message_is_shown_once(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->withSession(['status' => 'Saved for the flash test.'])
            ->get(route('watchlist.index'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Saved for the flash test.'));
        $this->assertStringContainsString('role="status">Saved for the flash test.', $html);
    }

    public function test_an_error_message_is_announced_as_an_alert(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['watchlist_error' => 'Flash error for the test.'])
            ->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('role="alert">Flash error for the test.', false);
    }

    public function test_every_layout_page_loads_the_submitting_state_script(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('js/forms.js', false)
            ->assertSee('data-saving="Saving…"', false);
    }

    public function test_the_pull_request_template_has_a_ui_checklist(): void
    {
        $template = file_get_contents(base_path('.azuredevops/pull_request_template.md'));

        foreach (['## UI checklist', 'x-empty-state', 'x-flash', 'submitting state', 'Page title', '390 px', 'dark theme'] as $item) {
            $this->assertStringContainsString($item, $template);
        }
    }
}
