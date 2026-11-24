<?php

namespace Tests\Feature;

use App\Models\MovieNight;
use App\Models\Role;
use App\Models\User;
use App\Support\MovieNightStatus;
use App\Support\ParticipantResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** S3-02: create, view, edit, cancel and list movie nights. */
class MovieNightTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Friday Sci-Fi Night',
            'starts_at' => now()->next('Friday')->setTime(20, 30)->format('Y-m-d\TH:i'),
            'location' => "Demo User 01's place, Hamra",
            'meeting_url' => '',
            'description' => 'Bring snacks',
        ], $overrides);
    }

    /** A night hosted by $host, with the host stored as an accepted participant (like MovieNightService). */
    private function night(User $host, array $attributes = []): MovieNight
    {
        $night = MovieNight::factory()->for($host, 'host')->create($attributes);
        $night->participants()->create(['user_id' => $host->id, 'response' => ParticipantResponse::ACCEPTED]);

        return $night;
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']))->save();

        return $admin;
    }

    public function test_member_creates_a_night_and_is_an_accepted_participant(): void
    {
        $host = User::factory()->create();

        $response = $this->actingAs($host)->post(route('movie-nights.store'), $this->validData());

        $night = MovieNight::firstOrFail();
        $response->assertRedirect(route('movie-nights.show', $night))
            ->assertSessionHas('status', 'Movie night created.');

        $this->assertSame($host->id, (int) $night->host_user_id);
        $this->assertSame(MovieNightStatus::PLANNING, $night->status);
        $this->assertSame('Bring snacks', $night->description);
        $this->assertDatabaseHas('movie_night_participants', [
            'movie_night_id' => $night->id,
            'user_id' => $host->id,
            'response' => ParticipantResponse::ACCEPTED,
        ]);
    }

    public function test_host_cannot_be_chosen_by_the_form(): void
    {
        $host = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($host)->post(route('movie-nights.store'), $this->validData(['host_user_id' => $other->id]));

        $this->assertSame($host->id, (int) MovieNight::firstOrFail()->host_user_id);
    }

    public function test_past_date_missing_place_and_bad_link_are_rejected(): void
    {
        $host = User::factory()->create();

        $this->actingAs($host)
            ->post(route('movie-nights.store'), $this->validData(['starts_at' => now()->subDay()->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('starts_at');

        $this->actingAs($host)
            ->post(route('movie-nights.store'), $this->validData(['location' => '', 'meeting_url' => '']))
            ->assertSessionHasErrors(['location', 'meeting_url']);

        $this->actingAs($host)
            ->post(route('movie-nights.store'), $this->validData(['location' => '', 'meeting_url' => 'abc']))
            ->assertSessionHasErrors('meeting_url');

        $this->actingAs($host)
            ->post(route('movie-nights.store'), $this->validData(['title' => 'ab']))
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('movie_nights', 0);
        $this->assertDatabaseCount('movie_night_participants', 0);
    }

    public function test_a_meeting_link_alone_is_enough(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('movie-nights.store'), $this->validData(['location' => '', 'meeting_url' => 'https://meet.example.com/abc']))
            ->assertSessionHasNoErrors();

        $this->assertNull(MovieNight::firstOrFail()->location);
    }

    public function test_only_host_participants_and_admins_can_open_a_night(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host);
        $guest = User::factory()->create();
        $night->participants()->create(['user_id' => $guest->id, 'response' => ParticipantResponse::PENDING]);

        $this->actingAs($host)->get(route('movie-nights.show', $night))->assertOk();
        $this->actingAs($guest)->get(route('movie-nights.show', $night))->assertOk();
        $this->actingAs($this->admin())->get(route('movie-nights.show', $night))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('movie-nights.show', $night))->assertForbidden();
        $this->actingAs($host)->get(route('movie-nights.show', 999999))->assertNotFound();
    }

    public function test_details_page_shows_the_night(): void
    {
        $host = User::factory()->create(['name' => 'Demo User 01']);
        $night = $this->night($host, [
            'title' => 'Friday Sci-Fi Night',
            'location' => null,
            'meeting_url' => 'https://meet.example.com/scifi',
            'description' => 'Bring snacks',
        ]);

        $this->actingAs($host)->get(route('movie-nights.show', $night))
            ->assertOk()
            ->assertSee('Friday Sci-Fi Night')
            ->assertSee('Hosted by Demo User 01')
            ->assertSee('Planning')
            ->assertSee('Bring snacks')
            ->assertSee('href="https://meet.example.com/scifi" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('Participants (1)');
    }

    public function test_host_edits_then_cancels_and_editing_is_refused_afterwards(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host);

        $this->actingAs($host)
            ->put(route('movie-nights.update', $night), $this->validData(['title' => 'Saturday Sci-Fi Night']))
            ->assertRedirect(route('movie-nights.show', $night));
        $this->assertSame('Saturday Sci-Fi Night', $night->fresh()->title);

        $this->actingAs($host)
            ->post(route('movie-nights.cancel', $night))
            ->assertSessionHasErrors('confirm_cancel');
        $this->assertSame(MovieNightStatus::PLANNING, $night->fresh()->status);

        $this->actingAs($host)
            ->post(route('movie-nights.cancel', $night), ['confirm_cancel' => '1'])
            ->assertRedirect(route('movie-nights.show', $night));

        $night->refresh();
        $this->assertSame(MovieNightStatus::CANCELLED, $night->status);
        $this->assertNotNull($night->cancelled_at);

        $this->actingAs($host)->get(route('movie-nights.edit', $night))->assertForbidden();
        $this->actingAs($host)->put(route('movie-nights.update', $night), $this->validData())->assertForbidden();
        $this->actingAs($host)->post(route('movie-nights.cancel', $night), ['confirm_cancel' => '1'])->assertForbidden();
        $this->actingAs($host)->get(route('movie-nights.show', $night))->assertSee('Cancelled');
    }

    public function test_started_or_confirmed_nights_cannot_be_edited(): void
    {
        $host = User::factory()->create();
        $started = $this->night($host);
        DB::table('movie_nights')->where('id', $started->id)->update(['starts_at' => now()->subHour()]);
        $confirmed = $this->night($host, ['status' => MovieNightStatus::CONFIRMED]);

        $this->actingAs($host)->get(route('movie-nights.edit', $started))->assertForbidden();
        $this->actingAs($host)->post(route('movie-nights.cancel', $started), ['confirm_cancel' => '1'])->assertForbidden();
        $this->actingAs($host)->get(route('movie-nights.edit', $confirmed))->assertForbidden();
    }

    public function test_other_members_cannot_edit_or_cancel(): void
    {
        $night = $this->night(User::factory()->create());
        $intruder = User::factory()->create();
        $night->participants()->create(['user_id' => $intruder->id, 'response' => ParticipantResponse::ACCEPTED]);

        $this->actingAs($intruder)->put(route('movie-nights.update', $night), $this->validData(['title' => 'Hacked']))
            ->assertForbidden();
        $this->actingAs($intruder)->post(route('movie-nights.cancel', $night), ['confirm_cancel' => '1'])
            ->assertForbidden();

        $this->assertNotSame('Hacked', $night->fresh()->title);
        $this->assertSame(MovieNightStatus::PLANNING, $night->fresh()->status);
    }

    public function test_tabs_list_hosting_invited_and_past(): void
    {
        $me = User::factory()->create();
        $this->night($me, ['title' => 'My upcoming night']);
        $this->night($me, ['title' => 'My cancelled night', 'status' => MovieNightStatus::CANCELLED, 'cancelled_at' => now()]);
        $invitation = $this->night(User::factory()->create(), ['title' => 'Friend night']);
        $invitation->participants()->create(['user_id' => $me->id, 'response' => ParticipantResponse::PENDING]);
        $this->night(User::factory()->create(), ['title' => 'Stranger night']);

        $this->actingAs($me)->get(route('movie-nights.index'))
            ->assertOk()->assertSee('My upcoming night')
            ->assertDontSee('My cancelled night')->assertDontSee('Friend night')->assertDontSee('Stranger night');

        $this->actingAs($me)->get(route('movie-nights.index', ['tab' => 'invited']))
            ->assertOk()->assertSee('Friend night')
            ->assertDontSee('My upcoming night')->assertDontSee('Stranger night');

        $this->actingAs($me)->get(route('movie-nights.index', ['tab' => 'past']))
            ->assertOk()->assertSee('My cancelled night')
            ->assertDontSee('My upcoming night')->assertDontSee('Stranger night');

        $this->actingAs($me)->get(route('movie-nights.index', ['tab' => 'other']))
            ->assertSessionHasErrors('tab');
    }

    public function test_empty_states(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)->get(route('movie-nights.index'))
            ->assertSee('You are not hosting any movie night yet.');
        $this->actingAs($me)->get(route('movie-nights.index', ['tab' => 'invited']))
            ->assertSee('Nobody has invited you yet.');
    }

    public function test_hosting_tab_pages_ten_nights_with_a_constant_query_count(): void
    {
        $host = User::factory()->create();
        foreach (range(1, 12) as $day) {
            $this->night($host, ['title' => "Night {$day}", 'starts_at' => now()->addDays($day)]);
        }

        DB::enableQueryLog();
        $this->actingAs($host)->get(route('movie-nights.index'))
            ->assertOk()
            ->assertSee('Night 1')->assertSee('Night 10')->assertDontSee('Night 11')
            ->assertSee('page=2', false);
        $firstPageQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->actingAs($host)->get(route('movie-nights.index', ['page' => 2]))
            ->assertOk()->assertSee('Night 11')->assertSee('Night 12');

        // Two rows on page 2 cost the same number of queries as ten rows on page 1: no N+1.
        $this->assertSame($firstPageQueries, count(DB::getQueryLog()));
    }

    public function test_title_is_escaped(): void
    {
        $host = User::factory()->create();
        $night = $this->night($host, ['title' => '<script>alert(1)</script>']);

        $this->actingAs($host)->get(route('movie-nights.show', $night))
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_guests_are_sent_to_login_and_menu_links_movie_nights(): void
    {
        $this->get(route('movie-nights.index'))->assertRedirect(route('login'));
        $this->post(route('movie-nights.store'), $this->validData())->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('movie-nights.index'))
            ->assertSee(route('movie-nights.index'), false)
            ->assertSee('Movie nights');
    }

    public function test_status_labels_live_in_one_place(): void
    {
        $this->assertSame(
            ['planning' => 'Planning', 'voting' => 'Voting', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled'],
            MovieNightStatus::LABELS,
        );
        $this->assertSame(MovieNightStatus::VALUES, array_keys(MovieNightStatus::LABELS));
    }
}
