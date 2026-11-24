<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Services\FollowSuggestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** S3-24: «Who to follow» suggestions. */
class FollowSuggestionTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name, array $attributes = []): User
    {
        return User::factory()->create(['name' => $name] + $attributes);
    }

    private function likes(User $user, Genre $genre): void
    {
        DB::table('user_genre_preferences')->insert(['user_id' => $user->id, 'genre_id' => $genre->id]);
    }

    private function reviews(User $user, int $count): void
    {
        foreach (range(1, $count) as $i) {
            Review::factory()->for($user)->for(Movie::factory())->create(['is_hidden' => false]);
        }
    }

    /** §10: 01 follows 02, 02 follows 03; 01 and 05 both like Science Fiction. */
    private function exampleData(): array
    {
        $u01 = $this->member('Demo User 01');
        $u02 = $this->member('Demo User 02');
        $u03 = $this->member('Demo User 03');
        $u05 = $this->member('Demo User 05');
        $u01->following()->attach($u02->id);
        $u02->following()->attach($u03->id);

        $sciFi = Genre::factory()->create(['name' => 'Science Fiction']);
        $this->likes($u01, $sciFi);
        $this->likes($u05, $sciFi);

        return [$u01, $u02, $u03, $u05];
    }

    public function test_feed_card_ranks_friends_of_friends_then_shared_genres(): void
    {
        [$u01, , $u03, $u05] = $this->exampleData();

        $this->actingAs($u01)->get(route('feed.index'))
            ->assertOk()
            ->assertSee('Who to follow')
            ->assertSeeInOrder(['Demo User 03', 'Followed by Demo User 02', 'Demo User 05', 'Also likes Science Fiction'])
            ->assertSee(route('users.suggestions'), false);

        $top = app(FollowSuggestionService::class)->top($u01);
        $this->assertSame([$u03->id, $u05->id], $top->pluck('id')->all());
        $this->assertSame([3, 2], $top->pluck('score')->all());
    }

    public function test_following_from_the_card_returns_to_the_feed_and_removes_the_suggestion(): void
    {
        [$u01, , $u03] = $this->exampleData();
        $this->actingAs($u01)->get(route('feed.index'))->assertSee('Followed by Demo User 02');

        $this->actingAs($u01)
            ->post(route('users.follow', $u03), ['return' => 'feed'])
            ->assertRedirect(route('feed.index'))
            ->assertSessionHas('status', 'You are now following Demo User 03.');

        $this->assertTrue($u01->following()->whereKey($u03->id)->exists());
        $this->actingAs($u01)->get(route('feed.index'))->assertDontSee('Followed by Demo User 02');
    }

    public function test_following_from_the_page_returns_to_the_page_and_unknown_return_goes_to_the_profile(): void
    {
        [$u01, , $u03, $u05] = $this->exampleData();

        $this->actingAs($u01)->post(route('users.follow', $u03), ['return' => 'suggestions'])
            ->assertRedirect(route('users.suggestions'));

        // Only known pages are allowed, so the field cannot send members to another site.
        $this->actingAs($u01)->post(route('users.follow', $u05), ['return' => 'https://evil.example'])
            ->assertRedirect(route('users.show', $u05));
    }

    public function test_blocked_members_are_never_suggested(): void
    {
        [$u01, $u02] = $this->exampleData();
        $blocked = $this->member('Blocked Member', ['is_blocked' => true]);
        $u02->following()->attach($blocked->id);

        $this->actingAs($u01)->get(route('users.suggestions'))
            ->assertOk()
            ->assertDontSee('Blocked Member');
    }

    public function test_me_people_i_follow_and_admins_without_reviews_are_excluded(): void
    {
        [$u01, $u02] = $this->exampleData();
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $quietAdmin = $this->member('Quiet Admin');
        $quietAdmin->role()->associate($adminRole)->save();
        $reviewingAdmin = $this->member('Reviewing Admin');
        $reviewingAdmin->role()->associate($adminRole)->save();
        $this->reviews($reviewingAdmin, 3);
        $u02->following()->attach([$quietAdmin->id, $reviewingAdmin->id, $u01->id]);

        $ids = app(FollowSuggestionService::class)->top($u01)->pluck('id');

        $this->assertNotContains($u01->id, $ids);
        $this->assertNotContains($u02->id, $ids);
        $this->assertNotContains($quietAdmin->id, $ids);
        $this->assertContains($reviewingAdmin->id, $ids);
    }

    public function test_admin_whose_only_reviews_are_hidden_is_not_suggested(): void
    {
        [$u01, $u02] = $this->exampleData();
        $admin = $this->member('Hidden Admin');
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']))->save();
        Review::factory()->for($admin)->for(Movie::factory())->create(['is_hidden' => true]);
        $u02->following()->attach($admin->id);

        $this->assertNotContains($admin->id, app(FollowSuggestionService::class)->top($u01)->pluck('id'));
    }

    public function test_reasons_for_several_mutuals_and_active_reviewers(): void
    {
        $me = $this->member('Me');
        $friends = collect(['Anna', 'Bilal', 'Carla'])->map(fn ($name) => $this->member($name));
        $star = $this->member('Star');
        foreach ($friends as $friend) {
            $me->following()->attach($friend->id);
            $friend->following()->attach($star->id);
        }
        $reviewer = $this->member('Busy Reviewer');
        $this->reviews($reviewer, 3);

        $top = app(FollowSuggestionService::class)->top($me);

        $this->assertSame('Followed by Anna and 2 others', $top->firstWhere('id', $star->id)['reason']);
        $this->assertSame(9, $top->firstWhere('id', $star->id)['score']);
        $this->assertSame('Active reviewer', $top->firstWhere('id', $reviewer->id)['reason']);
    }

    public function test_fresh_member_gets_popular_members(): void
    {
        $fresh = $this->member('Fresh Member');
        $popular = $this->member('Popular Pat');
        $lessPopular = $this->member('Second Sam');
        $popular->followers()->attach(User::factory()->count(3)->create()->pluck('id'));
        $lessPopular->followers()->attach(User::factory()->count(1)->create()->pluck('id'));

        $this->actingAs($fresh)->get(route('users.suggestions'))
            ->assertOk()
            ->assertSeeInOrder(['Popular Pat', 'Popular member', 'Second Sam'])
            ->assertSee('3 followers');
    }

    public function test_private_profiles_show_only_name_and_reason(): void
    {
        [$u01, $u02] = $this->exampleData();
        $private = $this->member('Private Person', ['is_profile_public' => false]);
        $u02->following()->attach($private->id);
        $private->followers()->attach(User::factory()->count(4)->create()->pluck('id'));

        $this->actingAs($u01)->get(route('users.suggestions'))
            ->assertSee('Private Person')
            ->assertSee('Followed by Demo User 02')
            ->assertDontSee('5 followers');
    }

    public function test_suggestions_use_at_most_four_queries(): void
    {
        [$u01] = $this->exampleData();

        DB::enableQueryLog();
        app(FollowSuggestionService::class)->top($u01);

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
    }

    public function test_suggestions_are_cached_until_the_member_follows_someone(): void
    {
        [$u01, $u02] = $this->exampleData();
        $service = app(FollowSuggestionService::class);
        $this->assertSame(2, $service->top($u01)->count());

        // Someone new appears, but the cached list stays for 15 minutes...
        $newcomer = $this->member('Newcomer');
        $u02->following()->attach($newcomer->id);
        $this->assertSame(2, $service->top($u01)->count());

        // ...until the member follows or unfollows someone.
        $this->actingAs($u01)->delete(route('users.unfollow', $u02));
        $this->assertNotSame(2, $service->top($u01)->count());
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('users.suggestions'))->assertRedirect(route('login'));
    }
}
