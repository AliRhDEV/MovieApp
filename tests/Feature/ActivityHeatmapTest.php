<?php

namespace Tests\Feature;

use App\Models\MovieList;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Models\WatchHistory;
use App\Services\ActivityHeatmapService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityHeatmapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // 12 Nov 2026, 18:00 in Beirut (UTC+2).
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 11, 12, 18, 0, 0, 'Asia/Beirut'));
        Carbon::setTestNow(CarbonImmutable::now());
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function beirut(string $dateTime): CarbonImmutable
    {
        return CarbonImmutable::parse($dateTime, 'Asia/Beirut')->utc();
    }

    private function watch(User $user, string $at): void
    {
        WatchHistory::factory()->for($user, 'user')->create(['watched_at' => $this->beirut($at)]);
    }

    private function review(User $user, string $at, bool $hidden = false): Review
    {
        return Review::factory()->for($user, 'user')->create([
            'is_hidden' => $hidden,
            'created_at' => $this->beirut($at),
        ]);
    }

    private function list(User $user, string $at, bool $public): void
    {
        MovieList::factory()->for($user, 'user')->create(['is_public' => $public, 'created_at' => $this->beirut($at)]);
    }

    /** §10 example: demo-user-01 watched 2 movies and wrote 1 review on 12 Nov 2026. */
    private function demoUser(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $this->watch($user, '2026-11-12 10:00');
        $this->watch($user, '2026-11-12 14:00');
        $this->review($user, '2026-11-12 15:00');

        return $user;
    }

    private function admin(): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => 'admin']), 'role')->create();
    }

    public function test_ac1_owner_sees_the_day_with_level_and_title(): void
    {
        $owner = $this->demoUser();

        $this->actingAs($owner)
            ->get(route('users.show', $owner))
            ->assertOk()
            ->assertSee('role="img"', false)
            ->assertSee('aria-label="3 activities in the last year"', false)
            ->assertSee('class="hm-l2"><title>3 activities on 12 Nov 2026</title>', false)
            ->assertSee('Less')
            ->assertSee('More');
    }

    public function test_ac2_another_member_sees_reviews_only_and_admin_sees_everything(): void
    {
        $owner = $this->demoUser();

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', $owner))
            ->assertSee('class="hm-l1"><title>1 activity on 12 Nov 2026</title>', false)
            ->assertSee('1 activity in the last year');

        $this->actingAs($this->admin())
            ->get(route('users.show', $owner))
            ->assertSee('<title>3 activities on 12 Nov 2026</title>', false);
    }

    public function test_ac3_no_heatmap_when_activity_is_off_or_profile_is_private(): void
    {
        $hiddenActivity = $this->demoUser(['show_activity' => false]);
        $privateProfile = $this->demoUser(['is_profile_public' => false]);
        $visitor = User::factory()->create();

        foreach ([$hiddenActivity, $privateProfile] as $owner) {
            $this->actingAs($visitor)
                ->get(route('users.show', $owner))
                ->assertOk()
                ->assertDontSee('heatmap-heading', false)
                ->assertDontSee('activities on', false);

            // The owner still sees their own heatmap.
            $this->actingAs($owner)
                ->get(route('users.show', $owner))
                ->assertSee('<title>3 activities on 12 Nov 2026</title>', false);
        }
    }

    public function test_ac4_hidden_reviews_and_private_lists_never_count(): void
    {
        $owner = User::factory()->create();
        $this->review($owner, '2026-11-10 12:00', hidden: true);
        $this->list($owner, '2026-11-10 12:00', public: false);
        $this->list($owner, '2026-11-10 13:00', public: true);

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', $owner))
            ->assertSee('<title>1 activity on 10 Nov 2026</title>', false);
    }

    public function test_days_are_counted_in_beirut_time_in_winter_and_summer(): void
    {
        $owner = User::factory()->create();
        // 22:30 UTC on 11 Nov is 00:30 on 12 Nov in Beirut (UTC+2).
        WatchHistory::factory()->for($owner, 'user')->create(['watched_at' => '2026-11-11 22:30:00']);
        // 21:30 UTC on 1 Jul is 00:30 on 2 Jul in Beirut (UTC+3, summer time).
        WatchHistory::factory()->for($owner, 'user')->create(['watched_at' => '2026-07-01 21:30:00']);

        $days = app(ActivityHeatmapService::class)->forProfile($owner, true)['days'];

        $this->assertSame(1, $days['2026-11-12']);
        $this->assertSame(0, $days['2026-11-11']);
        $this->assertSame(1, $days['2026-07-02']);
        $this->assertSame(0, $days['2026-07-01']);
    }

    public function test_only_the_last_365_days_are_counted(): void
    {
        $owner = User::factory()->create();
        $this->watch($owner, '2025-11-13 12:00'); // first day of the range
        $this->watch($owner, '2025-11-12 12:00'); // one day too old

        $heatmap = app(ActivityHeatmapService::class)->forProfile($owner, true);

        $this->assertCount(365, $heatmap['days']);
        $this->assertSame('2025-11-13', $heatmap['from']);
        $this->assertSame('2026-11-12', $heatmap['to']);
        $this->assertSame(1, $heatmap['total']);
    }

    public function test_three_grouped_queries_and_cached_per_viewer_type(): void
    {
        $owner = $this->demoUser();
        $service = app(ActivityHeatmapService::class);

        DB::enableQueryLog();
        $service->forProfile($owner, true);
        $this->assertCount(3, DB::getQueryLog());

        DB::flushQueryLog();
        $service->forProfile($owner, true);
        $this->assertCount(0, DB::getQueryLog());

        // Visitors have their own cache entry without watch history (2 queries).
        $service->forProfile($owner, false);
        $this->assertCount(2, DB::getQueryLog());
        $this->assertSame(1, $service->forProfile($owner, false)['total']);
    }

    public function test_new_activity_refreshes_the_cache(): void
    {
        $owner = $this->demoUser();
        $service = app(ActivityHeatmapService::class);
        $this->assertSame(3, $service->forProfile($owner, true)['total']);

        $this->watch($owner, '2026-11-12 16:00');
        $this->assertSame(4, $service->forProfile($owner, true)['total']);

        $review = $owner->reviews()->first();
        $review->forceFill(['is_hidden' => true])->save();
        $this->assertSame(0, $service->forProfile($owner, false)['total']);
    }

    public function test_svg_stays_small_and_has_one_square_per_day(): void
    {
        $owner = $this->demoUser();

        $html = $this->actingAs($owner)->get(route('users.show', $owner))->getContent();
        preg_match('#<svg class="heatmap-svg".*?</svg>#s', $html, $match);

        $this->assertNotEmpty($match);
        $this->assertSame(365, substr_count($match[0], '<use '));
        $this->assertLessThan(30 * 1024, strlen($match[0]));
    }
}
