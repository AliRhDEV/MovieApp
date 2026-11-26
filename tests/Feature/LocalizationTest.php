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
}
