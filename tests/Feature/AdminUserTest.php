<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function createAccount(string $role = 'user'): User
    {
        $user = User::factory()->create();

        $user->role()->associate(
            Role::firstOrCreate(['name' => $role])
        );

        $user->save();

        return $user->refresh();
    }

    public function test_guests_cannot_manage_users(): void
    {
        $user = $this->createAccount();

        $this->get(route('admin.users.index'))
            ->assertRedirect(route('login'));

        $this->patch(route('admin.users.block', $user))
            ->assertRedirect(route('login'));

        $this->patch(route('admin.users.unblock', $user))
            ->assertRedirect(route('login'));

        $this->delete(route('admin.users.destroy', $user), [
            'confirm_delete' => '1',
        ])->assertRedirect(route('login'));

        $this->assertModelExists($user);
        $this->assertFalse($user->fresh()->is_blocked);
    }

    public function test_regular_users_cannot_manage_users(): void
    {
        $member = $this->createAccount();
        $target = $this->createAccount();

        $this->actingAs($member);

        $this->get(route('admin.users.index'))->assertForbidden();

        $this->patch(route('admin.users.block', $target))
            ->assertForbidden();

        $this->patch(route('admin.users.unblock', $target))
            ->assertForbidden();

        $this->delete(route('admin.users.destroy', $target), [
            'confirm_delete' => '1',
        ])->assertForbidden();

        $this->assertModelExists($target);
        $this->assertFalse($target->fresh()->is_blocked);
    }

    public function test_admin_can_see_users_and_shared_navigation(): void
    {
        $admin = $this->createAccount('admin');
        $member = $this->createAccount();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Manage users')
            ->assertSee($member->name)
            ->assertSee($member->email)
            ->assertSee('Your own account is protected.')
            ->assertSee(route('admin.dashboard'), false);
    }

    public function test_admin_can_search_by_name_and_email(): void
    {
        $admin = $this->createAccount('admin');

        $match = User::factory()->create([
            'name' => 'Unique Search Person',
            'email' => 'search-target@example.test',
        ]);

        $other = User::factory()->create([
            'name' => 'Unrelated Person',
            'email' => 'unrelated@example.test',
        ]);

        $this->actingAs($admin);

        foreach (['Unique Search', 'search-target@'] as $search) {
            $this->get(route('admin.users.index', ['q' => $search]))
                ->assertOk()
                ->assertSee($match->email)
                ->assertDontSee($other->email);
        }
    }

    public function test_search_with_no_matches_shows_empty_message(): void
    {
        $this->actingAs($this->createAccount('admin'))
            ->get(route('admin.users.index', [
                'q' => 'no-such-account-987654',
            ]))
            ->assertOk()
            ->assertSee('No users found.');
    }

    public function test_users_are_paginated_and_search_is_preserved(): void
    {
        $admin = $this->createAccount('admin');

        User::factory()->count(16)->create([
            'name' => 'Pagination Match',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.users.index', [
                'q' => 'Pagination Match',
            ]));

        $response
            ->assertOk()
            ->assertViewHas('users', function ($users) {
                return $users->count() === 15
                    && $users->total() === 16;
            })
            ->assertSee('Page 1 of 2')
            ->assertSee('q=Pagination', false);

        $this->get(route('admin.users.index', [
            'q' => 'Pagination Match',
            'page' => 2,
        ]))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 1);
    }

    public function test_user_text_is_escaped(): void
    {
        $admin = $this->createAccount('admin');

        User::factory()->create([
            'name' => '<script>alert("test")</script>',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('<script>alert("test")</script>')
            ->assertDontSee('<script>alert("test")</script>', false);
    }

    public function test_admin_can_block_and_unblock_an_account(): void
    {
        $admin = $this->createAccount('admin');
        $target = $this->createAccount();
        $originalToken = $target->remember_token;

        $this->actingAs($admin)
            ->patch(route('admin.users.block', $target))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertTrue($target->fresh()->is_blocked);
        $this->assertNotSame(
            $originalToken,
            $target->fresh()->remember_token
        );

        $this->patch(route('admin.users.unblock', $target))
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse($target->fresh()->is_blocked);
    }

    public function test_repeated_block_and_unblock_requests_are_harmless(): void
    {
        $admin = $this->createAccount('admin');
        $target = $this->createAccount();

        $this->actingAs($admin);

        foreach (range(1, 2) as $attempt) {
            $this->patch(route('admin.users.block', $target))
                ->assertRedirect(route('admin.users.index'));
        }

        $this->assertTrue($target->fresh()->is_blocked);

        foreach (range(1, 2) as $attempt) {
            $this->patch(route('admin.users.unblock', $target))
                ->assertRedirect(route('admin.users.index'));
        }

        $this->assertFalse($target->fresh()->is_blocked);
    }

    public function test_admin_cannot_block_or_delete_their_own_account(): void
    {
        $admin = $this->createAccount('admin');

        $this->actingAs($admin)
            ->patch(route('admin.users.block', $admin))
            ->assertForbidden();

        $this->delete(route('admin.users.destroy', $admin), [
            'confirm_delete' => '1',
        ])->assertForbidden();

        $this->assertModelExists($admin);
        $this->assertFalse($admin->fresh()->is_blocked);
    }

    public function test_delete_requires_explicit_confirmation(): void
    {
        $admin = $this->createAccount('admin');
        $target = $this->createAccount();

        $this->actingAs($admin);

        foreach ([[], ['confirm_delete' => '0']] as $data) {
            $this->from(route('admin.users.index'))
                ->delete(route('admin.users.destroy', $target), $data)
                ->assertRedirect(route('admin.users.index'))
                ->assertSessionHasErrors('confirm_delete');

            $this->assertModelExists($target);
        }
    }

    public function test_delete_removes_related_records_and_preserves_other_users(): void
    {
        $admin = $this->createAccount('admin');
        $target = $this->createAccount();
        $other = $this->createAccount();
        $movie = Movie::factory()->create();

        $review = $target->reviews()->create([
            'movie_id' => $movie->id,
            'rating' => 4,
            'body' => 'A review belonging to the deleted account.',
        ]);

        $list = $target->movieLists()->create([
            'title' => 'Disposable list',
            'is_public' => true,
        ]);

        $target->following()->attach($other->id);
        $other->following()->attach($target->id);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $target), [
                'confirm_delete' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertModelMissing($target);
        $this->assertModelMissing($review);
        $this->assertModelMissing($list);

        $this->assertDatabaseMissing('user_follows', [
            'follower_id' => $target->id,
        ]);

        $this->assertDatabaseMissing('user_follows', [
            'following_id' => $target->id,
        ]);

        $this->assertModelExists($admin);
        $this->assertModelExists($other);
        $this->assertModelExists($movie);
    }

    public function test_delete_removes_password_reset_token(): void
    {
        $admin = $this->createAccount('admin');
        $target = $this->createAccount();

        Password::broker('users')->createToken($target);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $target->email,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $target), [
                'confirm_delete' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $target->email,
        ]);
    }

    public function test_unknown_accounts_return_404(): void
    {
        $this->actingAs($this->createAccount('admin'));

        $this->patch('/admin/users/999999/block')->assertNotFound();
        $this->patch('/admin/users/999999/unblock')->assertNotFound();

        $this->delete('/admin/users/999999', [
            'confirm_delete' => '1',
        ])->assertNotFound();
    }
}
