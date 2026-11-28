<?php

namespace Tests\Feature;

use App\Models\DiscussionRoom;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieList;
use App\Models\MovieNight;
use App\Models\Person;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use ZipArchive;

class DataExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::clear();
    }

    public function test_export_contains_only_my_data_and_cleans_up_temporary_files(): void
    {
        $me = User::factory()->create([
            'name' => 'Hussein Hijazi',
            'bio' => 'My movies',
            'remember_token' => 'private-remember-token',
        ]);
        $me->update(['two_factor_secret' => 'private-two-factor-secret']);
        $other = User::factory()->create(['name' => 'Other Member']);
        $me->socialAccounts()->create(['provider' => 'google', 'provider_user_id' => 'secret-oauth-id']);
        $movie = Movie::factory()->create(['title' => 'My Film', 'tmdb_id' => 27205]);
        Review::factory()->for($me, 'user')->for($movie, 'movie')->create([
            'rating' => 5, 'body' => 'Excellent',
        ]);
        Review::factory()->for($other, 'user')->for($movie, 'movie')->create([
            'body' => 'Only another member wrote this',
        ]);
        $me->watchlistItems()->create(['movie_id' => $movie->id]);
        $me->watchHistory()->create(['movie_id' => $movie->id, 'watched_at' => now()]);
        $list = MovieList::factory()->for($me, 'user')->create(['title' => 'My Picks']);
        $list->items()->create(['movie_id' => $movie->id]);
        $me->following()->attach($other->id);

        $night = MovieNight::factory()->for($other, 'host')->create(['title' => 'Friday Night']);
        $participant = $night->participants()->create(['user_id' => $me->id, 'response' => 'accepted']);
        $candidate = $night->candidates()->create(['movie_id' => $movie->id, 'proposed_by' => $other->id]);
        $participant->vote()->create(['movie_night_candidate_id' => $candidate->id]);

        $room = DiscussionRoom::factory()->for($other, 'creator')->create(['name' => 'Film Club']);
        $me->discussionMessages()->create(['discussion_room_id' => $room->id, 'body' => 'My message']);
        $other->discussionMessages()->create(['discussion_room_id' => $room->id, 'body' => 'Secret other message']);

        $genre = Genre::factory()->create(['name' => 'Drama']);
        $person = Person::factory()->create(['name' => 'Demo Actor']);
        $me->favoriteGenres()->attach($genre->id);
        $me->favoritePeople()->attach($person->id);

        $before = glob(sys_get_temp_dir().'/movieapp-export-*');
        $response = $this->actingAs($me)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('profile.export'));
        $response->assertOk()->assertHeader('Content-Type', 'application/zip');
        $this->assertStringContainsString('movieapp-data-hussein-hijazi-',
            $response->baseResponse->headers->get('Content-Disposition'));

        $files = $this->unzip($response->streamedContent());
        $this->assertEqualsCanonicalizing([
            'profile.json', 'reviews.csv', 'lists.json', 'watchlist.csv', 'history.csv',
            'follows.json', 'movie-nights.json', 'messages.csv', 'preferences.json', 'README.txt',
        ], array_keys($files));
        $this->assertSame('Hussein Hijazi', json_decode($files['profile.json'], true)['name']);
        $this->assertSame(['google'], json_decode($files['profile.json'], true)['social_providers']);
        $this->assertSame('My Picks', json_decode($files['lists.json'], true)[0]['title']);
        $this->assertSame(27205, json_decode($files['lists.json'], true)[0]['movies'][0]['tmdb_id']);
        $this->assertSame('Friday Night', json_decode($files['movie-nights.json'], true)[0]['title']);
        $this->assertSame('accepted', json_decode($files['movie-nights.json'], true)[0]['my_response']);
        $this->assertSame(27205, json_decode($files['movie-nights.json'], true)[0]['my_vote']['tmdb_id']);
        $this->assertSame('Drama', json_decode($files['preferences.json'], true)['genres'][0]['name']);
        $this->assertStringContainsString('My message', $files['messages.csv']);
        $this->assertStringContainsString('My Film', $files['reviews.csv']);
        $this->assertStringContainsString('My Film', $files['watchlist.csv']);
        $this->assertStringContainsString('My Film', $files['history.csv']);
        $this->assertStringContainsString('Other Member', $files['follows.json']);

        $contents = implode('', $files);
        foreach (['private-remember-token', 'private-two-factor-secret', 'secret-oauth-id', $me->password,
            'Only another member wrote this', 'Secret other message', $other->email] as $secret) {
            $this->assertStringNotContainsString($secret, $contents);
        }
        $this->assertSame($before, glob(sys_get_temp_dir().'/movieapp-export-*'));
    }

    public function test_csv_has_a_utf8_bom_and_neutralizes_formula_cells(): void
    {
        $me = User::factory()->create();
        $movie = Movie::factory()->create(['title' => 'فيلم عربي']);
        Review::factory()->for($me, 'user')->for($movie, 'movie')->create([
            'body' => '=SUM(1,2) فيلم',
        ]);

        $response = $this->actingAs($me)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('profile.export'));
        $files = $this->unzip($response->streamedContent());

        $this->assertStringStartsWith("\xEF\xBB\xBF", $files['reviews.csv']);
        $this->assertStringContainsString("'=SUM(1,2) فيلم", $files['reviews.csv']);
        $this->assertStringContainsString('فيلم عربي', $files['reviews.csv']);
    }

    public function test_guests_redirect_and_a_password_must_be_confirmed_before_export(): void
    {
        $this->post(route('profile.export'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('profile.edit'))
            ->assertSee('Download my data (.zip)')
            ->assertSee(route('profile.export'), false);
        $this->post(route('profile.export'))->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertOk()->assertSee('Confirm password');
        $this->withSession(['auth.password_confirmed_at' => time() - 10801])
            ->post(route('profile.export'))->assertRedirect(route('password.confirm'));
        $this->post(route('password.confirm.store'), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');
        $this->post(route('profile.export'))->assertRedirect(route('password.confirm'));

        $this->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'));
        $this->assertNotNull(session('auth.password_confirmed_at'));
        $download = $this->post(route('profile.export'));
        $download->assertOk();
        $this->unzip($download->streamedContent());
    }

    public function test_social_only_accounts_see_how_to_create_a_password(): void
    {
        $user = User::factory()->create(['password' => null]);

        $this->actingAs($user)->post(route('profile.export'))
            ->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))
            ->assertOk()->assertSee('Forgot password?')
            ->assertDontSee('name="password"', false);
    }

    public function test_fourth_export_in_an_hour_is_throttled(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        for ($i = 0; $i < 3; $i++) {
            $this->unzip($this->post(route('profile.export'))->streamedContent());
        }

        $this->post(route('profile.export'))->assertStatus(429);
    }

    private function unzip(string $content): array
    {
        $path = tempnam(sys_get_temp_dir(), 'export-test-');
        file_put_contents($path, $content);
        $zip = new ZipArchive();

        try {
            $this->assertTrue($zip->open($path) === true);
            $files = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                $files[$name] = $zip->getFromIndex($i);
            }

            return $files;
        } finally {
            $zip->close();
            unlink($path);
        }
    }
}
