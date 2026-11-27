<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\NewFollowerNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The top bar needs the member's role and unread notification count on every page.
 * Both are loaded with the signed-in user, so they must not cost queries of their own.
 */
class TopBarDataTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->role()->associate(Role::firstOrCreate(['name' => $role]));
        $user->save();

        return $user;
    }

    /** The user as the session guard loads it on a real request; actingAs() alone skips that query. */
    private function loadedBySession(User $user): User
    {
        return Auth::guard('web')->getProvider()->retrieveById($user->id);
    }

    public function test_role_and_unread_count_come_with_the_signed_in_user(): void
    {
        $admin = $this->account('admin');
        $admin->notify(new NewFollowerNotification($this->account()));
        $admin->notify(new NewFollowerNotification($this->account()));

        $loaded = $this->loadedBySession($admin);

        DB::enableQueryLog();

        $this->assertTrue($loaded->isAdmin());
        $this->assertSame(2, $loaded->unreadNotificationsCount());
        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_a_member_is_not_an_admin_and_read_notifications_are_not_counted(): void
    {
        $member = $this->account();
        $member->notify(new NewFollowerNotification($this->account()));
        $member->notify(new NewFollowerNotification($this->account()));
        $member->notifications()->first()->markAsRead();

        $loaded = $this->loadedBySession($member);

        $this->assertFalse($loaded->isAdmin());
        $this->assertSame(1, $loaded->unreadNotificationsCount());
    }

    public function test_only_the_members_own_notifications_are_counted(): void
    {
        $member = $this->account();
        $other = $this->account();
        $other->notify(new NewFollowerNotification($member));

        $this->assertSame(0, $this->loadedBySession($member)->unreadNotificationsCount());
        $this->assertSame(1, $this->loadedBySession($other)->unreadNotificationsCount());
    }

    public function test_a_user_loaded_any_other_way_gives_the_same_answers(): void
    {
        $admin = $this->account('admin');
        $admin->notify(new NewFollowerNotification($this->account()));

        $plain = User::findOrFail($admin->id);

        $this->assertTrue($plain->isAdmin());
        $this->assertSame(1, $plain->unreadNotificationsCount());
        $this->assertFalse($this->account()->isAdmin());
    }

    public function test_saving_the_signed_in_user_does_not_write_the_extra_columns(): void
    {
        $loaded = $this->loadedBySession($this->account());

        $loaded->name = 'New Name';
        $loaded->save();

        $this->assertSame('New Name', $loaded->fresh()->name);
    }

    public function test_the_top_bar_adds_no_queries_to_a_page(): void
    {
        $member = $this->account();
        $member->notify(new NewFollowerNotification($this->account()));

        $loaded = $this->loadedBySession($member);

        DB::enableQueryLog();

        $this->actingAs($loaded)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-unread-count="1"', false);

        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_logging_in_through_the_form_shows_the_right_menu(): void
    {
        $admin = $this->account('admin');

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(__('Admin dashboard'));
    }
}
