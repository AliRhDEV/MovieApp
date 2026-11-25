<?php

namespace Tests\Feature;

use App\Models\CalendarSyncEvent;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\User;
use App\Support\MovieNightStatus;
use App\Support\ParticipantResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** S3-19: access, headers, sequence bump, sync rows, upcoming movie, Google redirect, throttle. */
class CalendarExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.tmdb.token' => 'test-token']);
    }

    private function night(User $host, array $attributes = []): MovieNight
    {
        $night = MovieNight::factory()->for($host, 'host')->create($attributes);
        $night->participants()->create(['user_id' => $host->id, 'response' => ParticipantResponse::ACCEPTED]);

        return $night;
    }

    public function test_an_accepted_participant_downloads_the_night_ics(): void
    {
        $host = User::factory()->create();
        $participant = User::factory()->create();
        $night = $this->night($host, ['starts_at' => now()->addDays(3)->setTime(20, 30)]);
        $night->participants()->create(['user_id' => $participant->id, 'response' => ParticipantResponse::ACCEPTED]);

        $response = $this->actingAs($participant)->get(route('movie-nights.calendar.ics', $night));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/calendar; charset=utf-8');
        $response->assertHeader('content-disposition', 'attachment; filename="movie-night-'.$night->id.'.ics"');

        $body = $response->getContent();
        $this->assertStringContainsString('UID:movienight-'.$night->id.'@', $body);
        $this->assertStringContainsString("BEGIN:VCALENDAR\r\n", $body);
        $this->assertSame(0, preg_match('/(?<!\r)\n/', $body), 'every line must end with CRLF');

        $this->assertDatabaseHas('calendar_sync_events', [
            'user_id' => $participant->id,
            'provider' => 'ics',
            'movie_night_id' => $night->id,
            'sequence' => 0,
        ]);
    }

    public function test_the_location_is_escaped_per_rfc_5545(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host, ['location' => 'Hamra, Beirut; floor 2']);

        $response = $this->actingAs($host)->get(route('movie-nights.calendar.ics', $night));

        $response->assertOk();
        $this->assertStringContainsString('LOCATION:Hamra\\, Beirut\\; floor 2', $response->getContent());
    }

    public function test_a_stranger_cannot_download_the_night(): void
    {
        $host = User::factory()->create();
        $stranger = User::factory()->create();
        $night = $this->night($host);

        $this->actingAs($stranger)->get(route('movie-nights.calendar.ics', $night))->assertForbidden();
    }

    public function test_a_declined_participant_cannot_download_the_night(): void
    {
        $host = User::factory()->create();
        $declined = User::factory()->create();
        $night = $this->night($host);
        $night->participants()->create(['user_id' => $declined->id, 'response' => ParticipantResponse::DECLINED]);

        $this->actingAs($declined)->get(route('movie-nights.calendar.ics', $night))->assertForbidden();
    }

    public function test_sequence_bumps_and_an_out_of_date_notice_shows_after_the_host_changes_the_time(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host, ['starts_at' => now()->addDays(3)->setTime(20, 30)]);

        $this->actingAs($host)->get(route('movie-nights.calendar.ics', $night))->assertOk();

        $row = CalendarSyncEvent::where('user_id', $host->id)->where('provider', 'ics')->sole();
        $this->assertSame(0, $row->sequence);

        // The host changes the time later on; force real clock separation so this
        // doesn't depend on two saves landing in different timestamp seconds.
        Carbon::setTestNow(now()->addMinutes(5));
        $night->forceFill(['starts_at' => $night->starts_at->addHour()])->save();
        Carbon::setTestNow();
        $this->assertTrue($night->fresh()->updated_at->gt($row->fresh()->updated_at));

        $this->actingAs($host)->get(route('movie-nights.show', $night))
            ->assertSee('Your calendar copy is out of date');

        $second = $this->actingAs($host)->get(route('movie-nights.calendar.ics', $night));
        $second->assertOk();

        $this->assertSame(1, CalendarSyncEvent::where('user_id', $host->id)->where('provider', 'ics')->sole()->sequence);
        $this->assertSame(1, CalendarSyncEvent::where('movie_night_id', $night->id)->where('provider', 'ics')->count());
    }

    public function test_a_cancelled_night_never_exported_shows_a_flash_instead_of_a_file(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host, ['status' => MovieNightStatus::CANCELLED, 'cancelled_at' => now()]);

        $response = $this->actingAs($host)->get(route('movie-nights.calendar.ics', $night));

        $response->assertRedirect(route('movie-nights.show', $night));
        $response->assertSessionHas('status');
        $this->assertDatabaseMissing('calendar_sync_events', ['movie_night_id' => $night->id]);
    }

    public function test_a_cancelled_night_exported_earlier_can_be_downloaded_once_more_as_a_cancellation(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host);

        $this->actingAs($host)->get(route('movie-nights.calendar.ics', $night))->assertOk();

        $night->forceFill(['status' => MovieNightStatus::CANCELLED, 'cancelled_at' => now()])->save();

        $response = $this->actingAs($host)->get(route('movie-nights.calendar.ics', $night));

        $response->assertOk();
        $this->assertStringContainsString('METHOD:CANCEL', $response->getContent());
        $this->assertStringContainsString('STATUS:CANCELLED', $response->getContent());
    }

    public function test_google_calendar_redirects_with_the_right_dates_and_text(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host, [
            'title' => 'Friday Sci-Fi Night',
            'starts_at' => '2026-11-20 18:30:00',
        ]);

        $response = $this->actingAs($host)->get(route('movie-nights.calendar.google', $night));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://calendar.google.com/calendar/render?', $location);
        $this->assertStringContainsString('action=TEMPLATE', $location);
        $this->assertStringContainsString('dates=20261120T183000Z', $location);

        $this->assertDatabaseHas('calendar_sync_events', [
            'user_id' => $host->id,
            'provider' => 'google_link',
            'movie_night_id' => $night->id,
        ]);
    }

    public function test_an_upcoming_movie_returns_an_all_day_ics_and_a_past_one_404s(): void
    {
        $user = User::factory()->create();
        $future = now()->addMonths(8)->toDateString();

        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205, 'title' => 'Inception', 'release_date' => $future,
            ], 200),
            'api.themoviedb.org/3/movie/155*' => Http::response([
                'id' => 155, 'title' => 'The Dark Knight', 'release_date' => '2008-07-16',
            ], 200),
        ]);

        $upcoming = $this->actingAs($user)->get(route('movies.calendar.ics', 27205));
        $upcoming->assertOk();
        $upcoming->assertHeader('content-type', 'text/calendar; charset=utf-8');
        $this->assertStringContainsString('UID:release-27205@', $upcoming->getContent());
        $this->assertStringContainsString('DTSTART;VALUE=DATE:', $upcoming->getContent());

        $this->actingAs($user)->get(route('movies.calendar.ics', 155))->assertNotFound();
    }

    public function test_export_routes_are_throttled(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host);

        $last = null;
        for ($i = 0; $i < 31; $i++) {
            $last = $this->actingAs($host)->get(route('movie-nights.calendar.ics', $night));
        }

        $last->assertStatus(429);
    }
}
