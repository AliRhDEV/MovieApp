<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_edit_or_update_profiles(): void
    {
        $this->get('/profile/edit')
            ->assertRedirect(route('login'));

        $this->patch('/profile', [])
            ->assertRedirect(route('login'));
    }

    public function test_user_can_open_their_edit_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile/edit')
            ->assertOk()
            ->assertSee('Edit profile')
            ->assertSee($user->email);
    }

    public function test_user_can_update_their_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Updated Name',
            'email' => 'updated@example.test',
            'bio' => 'I enjoy watching movies.',
        ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('updated@example.test', $user->email);
        $this->assertSame('I enjoy watching movies.', $user->bio);
        $this->assertNull($user->email_verified_at);
    }

    public function test_unchanged_email_keeps_verification(): void
    {
        $user = User::factory()->create();
        $verifiedAt = $user->email_verified_at->toDateTimeString();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'bio' => null,
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            $verifiedAt,
            $user->fresh()->email_verified_at->toDateTimeString()
        );
    }

    public function test_another_users_email_is_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $originalEmail = $user->email;

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $other->email,
        ])->assertSessionHasErrors('email');

        $this->assertSame($originalEmail, $user->fresh()->email);
    }

    public function test_invalid_profile_fields_are_rejected(): void
    {
        $user = User::factory()->create();
        $originalName = $user->name;

        $this->actingAs($user)->patch('/profile', [
            'name' => '',
            'email' => 'invalid-email',
            'bio' => str_repeat('a', 2001),
        ])->assertSessionHasErrors(['name', 'email', 'bio']);

        $this->assertSame($originalName, $user->fresh()->name);
    }

    public function test_user_can_upload_an_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ])->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);

        $this->get('/profile/edit')
            ->assertOk()
            ->assertSee(asset('storage/'.$user->avatar_path), false);

        $this->get(route('users.show', ['user' => $user->id]))
            ->assertOk()
            ->assertSee(asset('storage/'.$user->avatar_path), false);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->create(
                'document.pdf',
                100,
                'application/pdf'
            ),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_oversized_avatar_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()
                ->image('large.jpg')
                ->size(2049),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_updating_without_upload_keeps_existing_avatar(): void
    {
        $user = User::factory()->create([
            'avatar_path' => 'avatars/existing.jpg',
        ]);

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Updated Name',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            'avatars/existing.jpg',
            $user->fresh()->avatar_path
        );
    }

    public function test_submitted_user_id_cannot_target_another_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $originalOtherName = $other->name;

        $this->actingAs($user)->patch('/profile', [
            'user_id' => $other->id,
            'id' => $other->id,
            'name' => 'My Updated Name',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('My Updated Name', $user->fresh()->name);
        $this->assertSame($originalOtherName, $other->fresh()->name);
    }

    public function test_profile_update_ignores_protected_fields(): void
    {
        $user = User::factory()->create();
        $user->refresh();

        $original = $user->getRawOriginal();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => 999,
            'is_blocked' => true,
            'password' => 'changed-password',
            'provider' => 'github',
            'provider_id' => '123',
            'avatar_path' => 'avatars/injected.jpg',
            'is_profile_public' => false,
            'show_activity' => false,
        ])->assertSessionHasNoErrors();

        $user->refresh();

        foreach ([
            'role_id',
            'is_blocked',
            'password',
            'provider',
            'provider_id',
            'avatar_path',
            'is_profile_public',
            'show_activity',
        ] as $field) {
            $this->assertSame(
                $original[$field],
                $user->getRawOriginal($field),
                "The {$field} field must remain unchanged."
            );
        }
    }
}
