<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.tmdb.token' => 'test-token']);
        Cache::flush();
    }

    private function fakeTrending(int $count = 12): void
    {
        $results = [];
        for ($i = 1; $i <= $count; $i++) {
            $results[] = ['id' => 1000 + $i, 'title' => "Trending {$i}", 'poster_path' => "/poster{$i}.jpg"];
        }

        Http::fake(['api.themoviedb.org/3/trending/movie/week*' => Http::response(['results' => $results])]);
    }

    private function review(array $user = [], array $review = [], string $title = 'Interstellar'): Review
    {
        return Review::factory()
            ->for(User::factory()->create($user + ['name' => 'Karim Haddad']), 'user')
            ->for(Movie::factory()->create(['title' => $title, 'poster_path' => '/inter.jpg']), 'movie')
            ->create($review + ['rating' => 5, 'body' => 'The docking scene still gives me chills.', 'is_hidden' => false, 'has_spoilers' => false]);
    }

    public function test_ac1_guest_sees_hero_buttons_and_features(): void
    {
        $this->fakeTrending();

        $this->get('/')
            ->assertOk()
            ->assertViewIs('landing')
            ->assertSee('Discover, review and watch movies with your friends')
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('auth.google').'"', false)
            ->assertSee('href="'.route('auth.github').'"', false)
            ->assertSee('Reviews and ratings')
            ->assertSee('Lists and watchlist')
            ->assertSee('Follow and feed')
            ->assertSee('Movie nights')
            ->assertSee('Discussions')
            ->assertSee('Recommendations')
            ->assertSee('This product uses the TMDB API but is not endorsed or certified by TMDB.');
    }

    public function test_fr3_trending_strip_shows_ten_posters_lazy_after_the_third(): void
    {
        $this->fakeTrending(12);

        $html = $this->get('/')->assertOk()->assertSee('Trending this week')->getContent();

        $this->assertSame(10, substr_count($html, 'src="https://image.tmdb.org/t/p/w185/poster'));
        $this->assertStringNotContainsString('/poster11.jpg', $html);
        preg_match_all('#<img src="https://image.tmdb.org/t/p/w185/poster(\d+)\.jpg"[^>]*>#', $html, $posters);
        $lazy = array_map(fn ($tag) => str_contains($tag, 'loading="lazy"'), $posters[0]);
        $this->assertSame([false, false, false, true, true, true, true, true, true, true], $lazy, 'the first 3 posters load at once, the rest lazily (NFR-1)');
    }

    public function test_trending_is_cached_for_six_hours(): void
    {
        $this->fakeTrending();

        $this->get('/')->assertOk();
        $this->get('/')->assertOk();
        Http::assertSentCount(1);

        $this->travel(6 * 60 + 1)->minutes();
        $this->get('/')->assertOk();
        Http::assertSentCount(2);
    }

    public function test_ac2_members_and_admins_are_redirected(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('movies.index'));

        $admin = User::factory()->for(Role::firstOrCreate(['name' => 'admin']), 'role')->create();
        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
        Http::assertNothingSent();
    }

    public function test_ac3_tmdb_down_hides_the_strip_but_the_page_works(): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response(['status_message' => 'down'], 503)]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Trending this week')
            ->assertDontSee('data-feature="landing-trending"', false)
            ->assertSee('Create an account');
    }

    public function test_no_tmdb_token_hides_the_strip(): void
    {
        config(['services.tmdb.token' => null]);
        Http::fake();

        $this->get('/')->assertOk()->assertDontSee('Trending this week');
        Http::assertNothingSent();
    }

    public function test_ac4_only_public_good_reviews_are_shown(): void
    {
        $this->fakeTrending();
        $this->review([], [], 'Interstellar');
        $this->review(['name' => 'Hidden Author'], ['is_hidden' => true], 'Hidden Movie');
        $this->review(['name' => 'Private Author', 'is_profile_public' => false], [], 'Private Movie');
        $this->review(['name' => 'Quiet Author', 'show_activity' => false], [], 'Quiet Movie');
        $this->review(['name' => 'Blocked Author', 'is_blocked' => true], [], 'Blocked Movie');
        $this->review(['name' => 'Spoiler Author'], ['has_spoilers' => true], 'Spoiler Movie');
        $this->review(['name' => 'Low Author'], ['rating' => 3], 'Average Movie');

        $this->get('/')
            ->assertOk()
            ->assertSee('From the community')
            ->assertSee('Interstellar')
            ->assertSee('The docking scene still gives me chills.')
            ->assertSee('Karim')
            ->assertDontSee('Haddad')
            ->assertDontSee('Hidden Movie')
            ->assertDontSee('Private Movie')
            ->assertDontSee('Quiet Movie')
            ->assertDontSee('Blocked Movie')
            ->assertDontSee('Spoiler Movie')
            ->assertDontSee('Average Movie');
    }

    public function test_fr5_three_newest_reviews_and_140_character_excerpt(): void
    {
        $this->fakeTrending();
        foreach (['Oldest', 'Second', 'Third', 'Newest'] as $i => $title) {
            $this->review(['name' => "Member{$i}"], ['created_at' => now()->subDays(10 - $i), 'body' => str_repeat('a', 200)], $title);
        }

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('Oldest', $html);
        foreach (['Second', 'Third', 'Newest'] as $title) {
            $this->assertStringContainsString($title, $html);
        }
        $this->assertStringContainsString(str_repeat('a', 140).'...', $html);
        $this->assertStringNotContainsString(str_repeat('a', 141), $html);
        $this->assertLessThan(strpos($html, 'Second'), strpos($html, 'Newest'), 'newest first');
    }

    public function test_no_reviews_hides_the_community_section(): void
    {
        $this->fakeTrending();

        $this->get('/')->assertOk()->assertDontSee('From the community');
    }

    public function test_ac5_title_description_and_open_graph_tags(): void
    {
        $this->fakeTrending();

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Discover, review and watch movies with your friends · MovieApplication</title>', false)
            ->assertSee('<meta name="description" content="', false)
            ->assertSee('<meta property="og:title" content="MovieApplication | Discover, review and watch movies with your friends">', false)
            ->assertSee('<meta property="og:description" content="', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/icons/icon-512.png').'">', false)
            ->assertSee('<meta property="og:url" content="'.route('home').'">', false);
    }

    public function test_nfr2_at_most_three_database_queries(): void
    {
        $this->fakeTrending();
        $this->review();

        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn ($sql) => ! str_contains($sql, 'sessions'));

        $this->assertLessThanOrEqual(3, $queries->count(), $queries->implode("\n"));
    }

    public function test_landing_page_is_translated(): void
    {
        $this->fakeTrending();

        $this->withHeader('Accept-Language', 'fr')->get('/')
            ->assertOk()
            ->assertSee('Découvrez, notez et regardez des films avec vos amis')
            ->assertSee('lang="fr"', false);
    }

    public function test_welcome_page_is_gone(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/welcome.blade.php'));
        $this->assertSame('home', app('router')->getRoutes()->match(request()->create('/'))->getName());
    }
}
