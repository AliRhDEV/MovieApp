<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AccountDeletionService
{
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Lock the role so two administrators cannot both delete the last account.
            $adminRole = Role::query()->where('name', 'admin')->lockForUpdate()->first();
            if ($adminRole && (int) $user->role_id === $adminRole->id
                && $adminRole->users()->count() <= 1) {
                throw ValidationException::withMessages([
                    'account' => __('You are the last administrator.'),
                ]);
            }

            Password::broker('users')->deleteToken($user);
            $user->notifications()->delete(); // Polymorphic notifications have no user FK.
            $user->tokens()->delete(); // API tokens are polymorphic too (S4-06 BR-4).
            DB::table('sessions')->where('user_id', $user->id)->delete();

            // Foreign keys cascade owned rows and null out references to this member.
            $user->delete();

            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)
                && ! Storage::disk('public')->delete($user->avatar_path)) {
                throw new \RuntimeException('The avatar could not be deleted.');
            }
        });
    }
}
