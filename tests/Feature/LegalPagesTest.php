<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** S4-19: About, Privacy policy and Terms of use. */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac1_guest_opens_the_three_pages_with_a_last_updated_date(): void
    {
        foreach (['about' => 'About MovieApplication', 'privacy' => 'Privacy policy', 'terms' => 'Terms of use'] as $path => $heading) {
            $this->get('/'.$path)
                ->assertOk()
                ->assertSee($heading)
                ->assertSee('Last updated: 1 December 2026');
        }

        $this->assertSame('/about', route('pages.about', [], false));
        $this->assertSame('/privacy', route('pages.privacy', [], false));
        $this->assertSame('/terms', route('pages.terms', [], false));
    }

    public function test_members_can_read_the_pages_too_and_see_the_normal_top_bar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/privacy')
            ->assertOk()
            ->assertSee('Open account menu', false);
    }

    public function test_guests_get_a_simple_top_bar_with_a_log_in_link(): void
    {
        $this->get('/terms')->assertOk()
            ->assertSee(route('login'), false)
            ->assertDontSee('Open account menu', false);
    }

    public function test_ui1_privacy_and_terms_have_a_table_of_contents_but_about_does_not(): void
    {
        $this->get('/privacy')->assertSee('On this page')->assertSee('href="#section-1"', false);
        $this->get('/terms')->assertSee('On this page');
        $this->get('/about')->assertDontSee('On this page');
    }

    public function test_ac3_footer_shows_the_four_items_on_the_app_and_error_layouts(): void
    {
        foreach (['/about', '/no-such-page'] as $path) {
            $this->get($path)
                ->assertSee('href="'.route('pages.about').'"', false)
                ->assertSee('href="'.route('pages.privacy').'"', false)
                ->assertSee('href="'.route('pages.terms').'"', false)
                ->assertSee('This product uses the TMDB API but is not endorsed or certified by TMDB.')
                ->assertSee('images/tmdb-logo.svg', false);
        }
    }

    public function test_the_footer_shows_on_the_guest_landing_page(): void
    {
        config(['services.tmdb.token' => 'test-token']);
        Http::fake(['*' => Http::response(['results' => []])]);

        $this->get('/')->assertOk()->assertSee(route('pages.privacy'), false);
    }

    public function test_ac2_register_form_has_the_agreement_sentence_with_both_links(): void
    {
        $this->get('/register')->assertOk()
            ->assertSee('By creating an account you agree to the', false)
            ->assertSee('href="'.route('pages.terms').'"', false)
            ->assertSee('href="'.route('pages.privacy').'"', false);
    }

    public function test_fr4_registering_stores_when_the_terms_were_accepted(): void
    {
        $this->post('/register', [
            'name' => 'New Member',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect();

        $this->assertNotNull(User::where('email', 'new@example.com')->value('terms_accepted_at'));
        $this->assertNull(User::factory()->create()->terms_accepted_at);
    }

    public function test_pages_follow_the_language_and_fall_back_to_english(): void
    {
        $this->withSession(['locale' => 'fr'])->get('/privacy')
            ->assertOk()->assertSee('Politique de confidentialité')->assertSee('Dernière mise à jour');

        $this->withSession(['locale' => 'ar'])->get('/terms')
            ->assertOk()->assertSee('شروط الاستخدام')->assertSee('dir="rtl"', false);
    }

    public function test_the_contact_line_uses_the_configured_email_or_the_team(): void
    {
        $this->get('/about')->assertSee('any member of the project team');

        config(['legal.contact_email' => 'team@example.com']);
        $this->get('/about')->assertSee('team@example.com');
    }

    public function test_nfr1_markdown_is_rendered_in_safe_mode(): void
    {
        $path = resource_path('content/about.en.md');
        File::put($path, "Updated: 2026-12-01\n\n# Test page\n\n## Part\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1)) **bold**\n");

        try {
            $response = $this->get('/about')->assertOk()->assertSee('<strong>bold</strong>', false);
            $response->assertDontSee('<script>alert(1)</script>', false);
            $response->assertDontSee('href="javascript:', false);
        } finally {
            File::delete($path);
        }
    }

    public function test_br1_every_users_column_is_known_so_the_privacy_policy_is_checked_when_one_is_added(): void
    {
        // If this fails, a column was added to or removed from users: update resources/content/privacy*.md, then this list.
        $this->assertEqualsCanonicalizing([
            'id', 'name', 'email', 'email_verified_at', 'password', 'remember_token', 'created_at', 'updated_at',
            'role_id', 'bio', 'avatar_path', 'is_profile_public', 'show_activity', 'avatar', 'is_blocked',
            'provider', 'provider_id', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
            'weekly_digest', 'digest_sent_at', 'locale', 'theme', 'terms_accepted_at', 'preferences_completed_at',
        ], Schema::getColumnListing('users'));
    }

    public function test_the_privacy_policy_mentions_what_is_really_collected(): void
    {
        $text = File::get(resource_path('content/privacy.md'));

        foreach (['email address', 'avatar', 'two-factor', 'reviews', 'watchlist', 'movie nights', 'messages', 'API tokens',
            'Google Gemini', 'TMDB', 'XSRF-TOKEN', 'Download my data (.zip)', 'Delete my account', 'Public profile', 'Show my activity'] as $word) {
            $this->assertStringContainsString($word, $text, "privacy.md should mention: {$word}");
        }
    }
}
