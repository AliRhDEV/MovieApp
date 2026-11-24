<?php

namespace Tests\Feature;

use App\Models\DiscussionRoom;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\Person;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Notifications\NewFollowerNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_is_required_and_an_incorrect_one_does_not_delete_anything(): void
    {
        $this->delete(route('profile.destroy'))->assertRedirect(route('login'));
        $owner = User::factory()->create();

        $this->actingAs($owner)->delete(route('profile.destroy'))
            ->assertSessionHasErrors('current_password');
        $this->actingAs($owner)->delete(route('profile.destroy'), [
            'current_password' => 'incorrect',
        ])->assertSessionHasErrors('current_password');
        $this->assertModelExists($owner);
    }

    public function test_deletion_removes_owned_data_avatar_tokens_and_sessions_but_keeps_others(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/owner.jpg', 'avatar bytes');
        $owner = User::factory()->create(['avatar_path' => 'avatars/owner.jpg']);
        $other = User::factory()->create();
        $movie = Movie::factory()->create();
        $myReview = Review::factory()->for($owner, 'user')->for($movie, 'movie')->create();
        $otherReview = Review::factory()->for($other, 'user')->for($movie, 'movie')->create();
        $owner->reviewLikes()->create(['review_id' => $otherReview->id]);
        $list = $owner->movieLists()->create(['title' => 'My list', 'is_public' => true]);
        $list->movies()->attach($movie->id);
        $owner->watchlistItems()->create(['movie_id' => $movie->id]);
        $owner->watchHistory()->create(['movie_id' => $movie->id, 'watched_at' => now()]);
        $owner->following()->attach($other->id);
        $other->following()->attach($owner->id);
        $owner->favoriteGenres()->attach(Genre::factory()->create()->id);
        $owner->favoritePeople()->attach(Person::factory()->create()->id);
        $owner->socialAccounts()->create(['provider' => 'github', 'provider_user_id' => 'github-owner']);
        $night = MovieNight::factory()->for($owner, 'host')->create();
        $night->participants()->create(['user_id' => $owner->id]);
        $otherNight = MovieNight::factory()->for($other, 'host')->create();
        $otherNight->participants()->create(['user_id' => $owner->id]);
        $room = DiscussionRoom::factory()->for($other, 'creator')->create();
        $owner->discussionRoomMemberships()->attach($room->id);
        $owner->discussionMessages()->create([
            'discussion_room_id' => $room->id, 'body' => 'My discussion message',
        ]);
        $owner->calendarSyncEvents()->create([
            'provider' => 'demo', 'starts_at' => now()->addDay(),
        ]);
        $owner->notify(new NewFollowerNotification($other));
        Password::broker('users')->createToken($owner);
        DB::table('sessions')->insert([
            'id' => 'another-session-for-owner',
            'user_id' => $owner->id,
            'payload' => 'data',
            'last_activity' => time(),
        ]);

        $this->actingAs($owner)->delete(route('profile.destroy'), [
            'current_password' => 'password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your account has been deleted.');

        $this->assertGuest();
        $this->assertModelMissing($owner);
        $this->assertModelMissing($myReview);
        $this->assertModelMissing($list);
        $this->assertModelMissing($night);
        $this->assertDatabaseMissing('watchlist_items', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('watch_history', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('review_likes', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('movie_list_items', ['movie_list_id' => $list->id]);
        $this->assertDatabaseMissing('user_follows', ['follower_id' => $owner->id]);
        $this->assertDatabaseMissing('user_follows', ['following_id' => $owner->id]);
        $this->assertDatabaseMissing('user_genre_preferences', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('user_person_preferences', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('social_accounts', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('movie_night_participants', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('discussion_room_members', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('discussion_messages', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('calendar_sync_events', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $owner->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $owner->email]);
        $this->assertDatabaseMissing('sessions', ['id' => 'another-session-for-owner']);
        Storage::disk('public')->assertMissing('avatars/owner.jpg');
        $this->assertModelExists($other);
        $this->assertModelExists($otherReview);
        $this->assertModelExists($otherNight);
        $this->assertModelExists($room);
        $this->get(route('login'))->assertSee('Your account has been deleted.');
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_admin_deletion_uses_the_same_service_and_removes_the_avatar(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/target.jpg', 'avatar bytes');
        $admin = User::factory()->for(Role::firstOrCreate(['name' => 'admin']), 'role')->create();
        $target = User::factory()->create(['avatar_path' => 'avatars/target.jpg']);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $target), [
            'confirm_delete' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertModelMissing($target);
        Storage::disk('public')->assertMissing('avatars/target.jpg');
    }

    public function test_social_only_accounts_must_type_delete(): void
    {
        $owner = User::factory()->create(['password' => null]);
        $this->actingAs($owner)->delete(route('profile.destroy'), [
            'current_password' => 'password',
        ])->assertSessionHasErrors('confirm_text');
        $this->actingAs($owner)->delete(route('profile.destroy'), [
            'confirm_text' => 'delete',
        ])->assertSessionHasErrors('confirm_text');
        $this->assertModelExists($owner);
        $this->actingAs($owner)->delete(route('profile.destroy'), [
            'confirm_text' => 'DELETE',
        ])->assertRedirect(route('login'));
        $this->assertModelMissing($owner);
    }

    public function test_the_last_admin_cannot_delete_their_own_account(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $first = User::factory()->for($adminRole, 'role')->create();

        $this->actingAs($first)->delete(route('profile.destroy'), [
            'current_password' => 'password',
        ])->assertSessionHasErrors(['account' => 'You are the last administrator.']);
        $this->assertModelExists($first);

        $second = User::factory()->for($adminRole, 'role')->create();
        $this->actingAs($first)->delete(route('profile.destroy'), [
            'current_password' => 'password',
        ])->assertRedirect(route('login'));
        $this->assertModelMissing($first);
        $this->assertModelExists($second);
    }

    public function test_references_with_null_on_delete_remain_and_notification_has_fallback(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $movie = Movie::factory()->create();
        $moderated = Review::factory()->for($other, 'user')->for($movie, 'movie')->create([
            'moderated_by' => $owner->id,
        ]);
        $room = DiscussionRoom::factory()->create(['created_by' => $owner->id]);
        $message = $other->discussionMessages()->create([
            'discussion_room_id' => $room->id,
            'body' => 'This message remains',
            'hidden_by' => $owner->id,
            'is_hidden' => true,
        ]);
        $night = MovieNight::factory()->for($other, 'host')->create();
        $candidate = $night->candidates()->create([
            'movie_id' => $movie->id, 'proposed_by' => $owner->id,
        ]);
        $invitee = User::factory()->create();
        $participant = $night->participants()->create([
            'user_id' => $invitee->id, 'invited_by' => $owner->id,
        ]);
        $other->notify(new NewFollowerNotification($owner));

        $this->actingAs($owner)->delete(route('profile.destroy'), [
            'current_password' => 'password',
        ])->assertRedirect(route('login'));

        $this->assertNull($moderated->fresh()->moderated_by);
        $this->assertNull($room->fresh()->created_by);
        $this->assertNull($message->fresh()->hidden_by);
        $this->assertNull($candidate->fresh()->proposed_by);
        $this->assertNull($participant->fresh()->invited_by);
        $this->actingAs($other)->get(route('notifications.index'))
            ->assertOk()->assertSee('A deleted member')->assertSee('followed you.');
    }
}
