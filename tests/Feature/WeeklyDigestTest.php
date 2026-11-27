<?php

namespace Tests\Feature;

use App\Jobs\SendWeeklyDigest;
use App\Mail\WeeklyDigestMail;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\Review;
use App\Models\User;
use App\Support\ParticipantResponse;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class WeeklyDigestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.token' => 'test-token',
            'services.tmdb.base_url' => 'https://api.themoviedb.org/3',
        ]);

        Http::preventStrayRequests();
    }

    private function subscriber(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['weekly_digest' => true])->save();

        return $user;
    }

    private function likesScienceFiction(User $user): void
    {
        $genre = Genre::firstOrCreate(['tmdb_id' => 878], ['name' => 'Science Fiction']);
        $user->favoriteGenres()->attach($genre);
    }

    private function fakeUpcoming(array $movies): void
    {
        Http::fake(['api.themoviedb.org/3/discover/movie*' => Http::response(['results' => $movies])]);
    }

    private function upcoming(int $id, string $title, int $days = 10): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'release_date' => now()->addDays($days)->toDateString(),
            'popularity' => 100 - $id,
        ];
    }

    private function review(User $author, string $title, string $body = 'Great film.', array $extra = []): Review
    {
        $review = $author->reviews()->create([
            'movie_id' => Movie::factory()->create(['title' => $title])->id,
            'rating' => 5,
            'body' => $body,
        ]);

        if ($extra !== []) {
            $review->forceFill($extra)->save();
        }

        return $review;
    }

    private function sentMail(): WeeklyDigestMail
    {
        return Mail::sent(WeeklyDigestMail::class)->sole();
    }

    public function test_subscriber_gets_one_email_with_the_four_sections(): void
    {
        Mail::fake();
        $this->fakeUpcoming([$this->upcoming(1, 'Future Space Film'), $this->upcoming(2, 'Too Far Away', 45)]);
        $user = $this->subscriber();
        $this->likesScienceFiction($user);
        $friend = User::factory()->create(['name' => 'Demo Friend']);
        $user->following()->attach($friend);
        $this->review($friend, 'Reviewed Film');
        MovieNight::factory()->for($user, 'host')->create(['title' => 'Friday Sci-Fi Night', 'starts_at' => now()->addDays(2)]);
        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);

        $this->artisan('digest:send')->assertSuccessful();

        Mail::assertSent(WeeklyDigestMail::class, 1);
        $mail = $this->sentMail();
        $this->assertTrue($mail->hasTo($user->email));
        $mail->assertSeeInHtml('Future Space Film');
        $mail->assertDontSeeInHtml('Too Far Away');
        $mail->assertSeeInHtml('Reviewed Film');
        $mail->assertSeeInHtml('Demo Friend');
        $mail->assertSeeInHtml('Friday Sci-Fi Night');
        $mail->assertSeeInHtml('You have 1 unread notification.');
        $mail->assertSeeInHtml('digest/unsubscribe/'.$user->id);
        $mail->assertSeeInText('Future Space Film');
        $this->assertSame('<'.$mail->unsubscribeUrl.'>', $mail->headers()->text['List-Unsubscribe']);
        $this->assertNotNull($user->fresh()->digest_sent_at);
    }

    public function test_second_run_the_same_day_sends_nothing_more(): void
    {
        Mail::fake();
        $user = $this->subscriber();
        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);

        $this->artisan('digest:send')->assertSuccessful();
        $this->artisan('digest:send')->assertSuccessful();

        Mail::assertSent(WeeklyDigestMail::class, 1);

        $this->travel(7)->days();
        $this->artisan('digest:send')->assertSuccessful();

        Mail::assertSent(WeeklyDigestMail::class, 2);
    }

    public function test_nothing_to_report_sends_no_email(): void
    {
        Mail::fake();
        $user = $this->subscriber();

        $this->artisan('digest:send')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertNull($user->fresh()->digest_sent_at);
    }

    public function test_only_due_members_are_queued(): void
    {
        Queue::fake();
        $due = $this->subscriber();
        User::factory()->create();
        $this->subscriber(['email_verified_at' => null]);
        $this->subscriber()->forceFill(['is_blocked' => true])->save();
        $this->subscriber()->forceFill(['digest_sent_at' => now()->subDays(2)])->save();

        $this->artisan('digest:send')->assertSuccessful();

        Queue::assertPushed(SendWeeklyDigest::class, 1);
        Queue::assertPushed(SendWeeklyDigest::class, fn (SendWeeklyDigest $job) => $job->userId === $due->id);
    }

    public function test_user_option_queues_only_that_member(): void
    {
        Queue::fake();
        $this->subscriber();
        $chosen = $this->subscriber();

        $this->artisan('digest:send', ['--user' => $chosen->id])->assertSuccessful();

        Queue::assertPushed(SendWeeklyDigest::class, 1);
        Queue::assertPushed(SendWeeklyDigest::class, fn (SendWeeklyDigest $job) => $job->userId === $chosen->id);
    }

    public function test_hidden_old_and_private_reviews_are_left_out(): void
    {
        Mail::fake();
        $user = $this->subscriber();
        $visible = User::factory()->create();
        $inactive = User::factory()->create(['show_activity' => false]);
        $private = User::factory()->create(['is_profile_public' => false]);
        $stranger = User::factory()->create();
        $user->following()->attach([$visible->id, $inactive->id, $private->id]);
        $this->review($visible, 'Shown Film');
        $this->review($visible, 'Hidden Film', extra: ['is_hidden' => true]);
        $this->review($visible, 'Old Film', extra: ['created_at' => now()->subDays(8)]);
        $this->review($inactive, 'Activity Off Film');
        $this->review($private, 'Private Film');
        $this->review($stranger, 'Stranger Film');

        $this->artisan('digest:send')->assertSuccessful();

        $mail = $this->sentMail();
        $mail->assertSeeInHtml('Shown Film');

        foreach (['Hidden Film', 'Old Film', 'Activity Off Film', 'Private Film', 'Stranger Film'] as $title) {
            $mail->assertDontSeeInHtml($title);
        }
    }

    public function test_spoilers_and_member_markdown_are_not_shown_as_written(): void
    {
        Mail::fake();
        $user = $this->subscriber();
        $friend = User::factory()->create();
        $user->following()->attach($friend);
        $this->review($friend, 'Spoiled Film', 'The butler did it.', ['has_spoilers' => true]);
        $this->review($friend, 'Link Film', '[Click me](https://evil.example) <b>bold</b>');

        $this->artisan('digest:send')->assertSuccessful();

        $mail = $this->sentMail();
        $mail->assertDontSeeInHtml('The butler did it.');
        $mail->assertSeeInHtml('Contains spoilers');
        $mail->assertDontSeeInHtml('href="https://evil.example"', false);
        $mail->assertDontSeeInHtml('<b>bold</b>', false);
    }

    public function test_arabic_email_is_right_to_left_and_english_is_not(): void
    {
        Mail::fake();

        foreach (['ar', 'en'] as $locale) {
            $user = $this->subscriber();
            $user->forceFill(['locale' => $locale])->save();
            $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);
        }

        $this->artisan('digest:send')->assertSuccessful();

        [$arabic, $english] = Mail::sent(WeeklyDigestMail::class)->sortBy(fn (WeeklyDigestMail $mail) => $mail->user->id)->values()->all();
        $arabic->assertSeeInHtml('dir="rtl"', false);
        $arabic->assertDontSeeInHtml('dir="ltr"', false);
        $english->assertSeeInHtml('dir="ltr"', false);
        $english->assertDontSeeInHtml('dir="rtl"', false);
    }

    public function test_declined_and_later_movie_nights_are_left_out(): void
    {
        Mail::fake();
        $user = $this->subscriber();
        $host = User::factory()->create();
        $declined = MovieNight::factory()->for($host, 'host')->create(['title' => 'Declined Night', 'starts_at' => now()->addDays(2)]);
        $declined->participants()->create(['user_id' => $user->id, 'response' => ParticipantResponse::DECLINED]);
        $invited = MovieNight::factory()->for($host, 'host')->create(['title' => 'Invited Night', 'starts_at' => now()->addDays(3)]);
        $invited->participants()->create(['user_id' => $user->id]);
        MovieNight::factory()->for($user, 'host')->create(['title' => 'Later Night', 'starts_at' => now()->addDays(10)]);
        MovieNight::factory()->for($user, 'host')->cancelled()->create(['title' => 'Cancelled Night', 'starts_at' => now()->addDays(2)]);

        $this->artisan('digest:send')->assertSuccessful();

        $mail = $this->sentMail();
        $mail->assertSeeInHtml('Invited Night');

        foreach (['Declined Night', 'Later Night', 'Cancelled Night'] as $title) {
            $mail->assertDontSeeInHtml($title);
        }
    }

    public function test_upcoming_releases_are_fetched_once_per_genre(): void
    {
        Mail::fake();
        $this->fakeUpcoming([$this->upcoming(1, 'Shared Film')]);
        $this->likesScienceFiction($this->subscriber());
        $this->likesScienceFiction($this->subscriber());

        $this->artisan('digest:send')->assertSuccessful();

        Mail::assertSent(WeeklyDigestMail::class, 2);
        Http::assertSentCount(1);
    }

    public function test_tmdb_failure_still_sends_the_other_sections(): void
    {
        Mail::fake();
        Http::fake(['api.themoviedb.org/*' => Http::response([], 500)]);
        $user = $this->subscriber();
        $this->likesScienceFiction($user);
        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);

        $this->artisan('digest:send')->assertSuccessful();

        Mail::assertSent(WeeklyDigestMail::class, 1);
    }

    public function test_signed_link_unsubscribes_without_login(): void
    {
        $user = $this->subscriber();

        $this->get(URL::signedRoute('digest.unsubscribe', ['user' => $user->id]))
            ->assertOk()
            ->assertSee('You will no longer receive the weekly email.');

        $this->assertFalse($user->fresh()->weekly_digest);
    }

    public function test_tampered_link_is_refused(): void
    {
        $user = $this->subscriber();
        $other = $this->subscriber();
        $url = URL::signedRoute('digest.unsubscribe', ['user' => $user->id]);

        $this->get(str_replace("unsubscribe/{$user->id}?", "unsubscribe/{$other->id}?", $url))->assertForbidden();
        $this->get(route('digest.unsubscribe', ['user' => $user->id]))->assertForbidden();

        $this->assertTrue($user->fresh()->weekly_digest);
        $this->assertTrue($other->fresh()->weekly_digest);
    }

    public function test_members_are_not_subscribed_by_default(): void
    {
        $this->assertFalse(User::factory()->create()->fresh()->weekly_digest);
    }

    public function test_member_can_turn_the_weekly_email_on_and_off(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('Weekly email');

        $this->actingAs($user)->patch(route('profile.notifications.update'), ['weekly_digest' => '1'])
            ->assertRedirect(route('profile.edit'));
        $this->assertTrue($user->fresh()->weekly_digest);

        $this->actingAs($user)->patch(route('profile.notifications.update'))
            ->assertRedirect(route('profile.edit'));
        $this->assertFalse($user->fresh()->weekly_digest);
    }

    public function test_guests_cannot_change_the_setting(): void
    {
        $this->patch(route('profile.notifications.update'))->assertRedirect(route('login'));
    }

    public function test_digest_is_scheduled_fridays_at_ten_beirut_time(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'digest:send'));

        $this->assertNotNull($event);
        $this->assertSame('0 10 * * 5', $event->expression);
        $this->assertSame('Asia/Beirut', $event->timezone);
    }
}
