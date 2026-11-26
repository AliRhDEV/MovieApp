<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LocalMovieService;
use App\Services\MovieApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.tmdb.token' => 'test-token']);
    }

    public function test_guest_browser_language_picks_french(): void
    {
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9,en;q=0.5')
            ->get('/login')
            ->assertOk()
            ->assertSee('<html lang="fr" dir="ltr">', false);
    }

    public function test_guest_choice_is_kept_in_the_session(): void
    {
        $this->from('/login')
            ->post(route('locale.update'), ['locale' => 'ar'])
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'ar');

        $this->get('/login')->assertSee('<html lang="ar" dir="rtl">', false);
    }

    public function test_member_choice_is_saved_and_beats_session_and_browser(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/offline')
            ->post(route('locale.update'), ['locale' => 'ar'])
            ->assertRedirect('/offline');

        $this->assertSame('ar', $user->fresh()->locale);

        $this->actingAs($user->fresh())
            ->withSession(['locale' => 'fr'])
            ->withHeader('Accept-Language', 'fr')
            ->get('/offline')
            ->assertSee('<html lang="ar" dir="rtl">', false);
    }

    public function test_unsupported_language_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('locale.update'), ['locale' => 'de'])
            ->assertSessionHasErrors('locale');

        $this->assertSame('en', $user->fresh()->locale);
    }

    public function test_switcher_shows_each_language_in_its_own_script(): void
    {
        $this->get('/login')
            ->assertSee('English')
            ->assertSee('العربية')
            ->assertSee('Français');
    }

    public function test_tmdb_is_asked_in_french_and_falls_back_to_the_english_overview(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::sequence()
                ->push(['id' => 27205, 'title' => 'Inception', 'overview' => ''])
                ->push(['id' => 27205, 'title' => 'Inception', 'overview' => 'A thief who steals secrets.']),
        ]);
        app()->setLocale('fr');

        $movie = app(MovieApiService::class)->getMovieDetails(27205);

        $this->assertSame('A thief who steals secrets.', $movie['overview']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'language=fr-FR'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'language=en-US'));
    }

    public function test_saved_movies_are_always_fetched_in_english(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205,
                'title' => 'Inception',
                'overview' => 'A thief who steals secrets.',
                'genres' => [],
            ]),
        ]);
        app()->setLocale('ar');

        app(LocalMovieService::class)->findOrCreate(27205);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'language=en-US'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'language=ar-LB'));
    }

    public function test_language_picked_on_the_login_page_is_saved_at_sign_in(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post(route('locale.update'), ['locale' => 'fr']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('movies.index'));

        $this->assertSame('fr', $user->fresh()->locale);
    }

    public function test_saved_language_wins_when_nothing_was_picked_before_sign_in(): void
    {
        $user = User::factory()->create(['locale' => 'ar']);

        $this->withSession(['locale' => 'fr'])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('movies.index'));

        $this->assertSame('ar', $user->fresh()->locale);
    }

    public function test_a_new_account_keeps_the_browser_language(): void
    {
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')
            ->post(route('register.store'), [
                'name' => 'Nadia',
                'email' => 'nadia@example.com',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
            ])
            ->assertRedirect(route('movies.index'));

        $this->assertSame('fr', User::where('email', 'nadia@example.com')->value('locale'));
    }

    public function test_logging_out_keeps_the_language_and_translates_the_message(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('locale', 'fr')
            ->assertSessionHas('status', 'Vous avez été déconnecté.');
    }

    public function test_a_blocked_member_is_told_in_their_language(): void
    {
        $user = User::factory()->create(['locale' => 'ar', 'is_blocked' => true]);

        $this->actingAs($user)
            ->get('/offline')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'تم حظر حسابك. يرجى التواصل مع أحد المسؤولين.']);
    }
}
