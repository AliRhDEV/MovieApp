<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteAccountRequest;
use App\Http\Requests\UpdateNotificationSettingsRequest;
use App\Http\Requests\UpdatePrivacyRequest;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\ActivityHeatmapService;
use App\Services\TasteMatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('users.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'bio' => ['nullable', 'string', 'max:2000'],
            'avatar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        $user->name = $validated['name'];
        $user->bio = $validated['bio'] ?? null;

        if ($user->email !== $validated['email']) {
            $user->email = $validated['email'];
            $user->email_verified_at = null;
        }

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');

            if ($path === false) {
                throw ValidationException::withMessages([
                    'avatar' => __('The avatar could not be uploaded. Please try again.'),
                ]);
            }

            $user->avatar_path = $path;
        }

        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', __('Your profile has been updated.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->password === null) {
            throw ValidationException::withMessages([
                'current_password' => __('Your account uses Google or GitHub sign-in. Log out and use Forgot password to create a local password.'),
            ]);
        }

        $validated = $request->validate([
            'current_password' => [
                'required',
                'string',
                'current_password:web',
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(8),
            ],
        ]);

        $user->password = $validated['password'];
        $user->remember_token = Str::random(60);
        $user->save();

        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit')
            ->with('status', __('Your password has been changed.'));
    }

    public function updatePrivacy(UpdatePrivacyRequest $request): RedirectResponse
    {
        $privacy = $request->validated();
        $request->user()->update([
            'is_profile_public' => (bool) $privacy['is_profile_public'],
            'show_activity' => (bool) $privacy['show_activity'],
        ]);

        return redirect()->route('profile.edit')
            ->with('status', __('Your privacy settings have been updated.'));
    }

    public function updateNotifications(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        $request->user()
            ->forceFill(['weekly_digest' => (bool) $request->validated('weekly_digest')])
            ->save();

        return redirect()->route('profile.edit')
            ->with('status', __('Your notification settings have been updated.'));
    }

    public function destroy(DeleteAccountRequest $request, AccountDeletionService $accounts): RedirectResponse
    {
        $accounts->delete($request->user());

        // Normal logout rotates and saves the remember token, which would
        // reinsert this model after it has been deleted.
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', __('Your account has been deleted.'));
    }

    /** Show a user's public profile, respecting their privacy settings. */
    public function show(Request $request, User $user, TasteMatchService $tasteMatchService, ActivityHeatmapService $heatmapService): View
    {
        $viewer = $request->user();

        $isOwner = $viewer->is($user);
        $canSeeEverything = $isOwner || $viewer->isAdmin();

        // A private profile only shows the name to everyone except the owner and admins.
        $isRestricted = ! $user->is_profile_public && ! $canSeeEverything;

        // "Activity" means reviews and public lists; the owner and admins always see it.
        $showActivity = ! $isRestricted && ($user->show_activity || $canSeeEverything);

        $isFollowing = ! $isOwner
            && $viewer->following()->where('users.id', $user->id)->exists();

        $reviews = collect();
        $lists = collect();
        $followersCount = 0;
        $followingCount = 0;
        $tasteMatch = null;
        $badges = collect();
        $heatmap = null;

        if (! $isRestricted) {
            // Both numbers in one query; blocked accounts are not counted.
            $connections = DB::query()
                ->selectSub($user->followers()->where('users.is_blocked', false)->toBase()->selectRaw('COUNT(*)'), 'followers')
                ->selectSub($user->following()->where('users.is_blocked', false)->toBase()->selectRaw('COUNT(*)'), 'following')
                ->first();

            $followersCount = (int) $connections->followers;
            $followingCount = (int) $connections->following;
        }

        if ($showActivity) {
            $badges = $user->badges()->get();
            // Watch history is private: only the owner and admins see it in the heatmap (S3-25 FR-5).
            $heatmap = $heatmapService->forProfile($user, $canSeeEverything);

            if (! $isOwner) {
                $tasteMatch = $tasteMatchService->between($viewer, $user);
            }

            // Reviews hidden by a moderator (is_hidden) never appear on a profile.
            $reviews = $user->reviews()
                ->where('is_hidden', false)
                ->with('movie')
                ->withCount(['likes', 'comments'])
                ->latest()
                ->limit(10)
                ->get();

            $lists = $user->movieLists()
                ->where('is_public', true)
                ->withCount('movies')
                ->latest()
                ->limit(10)
                ->get();
        }

        return view('users.show', [
            'profileUser' => $user,
            'isOwner' => $isOwner,
            'isFollowing' => $isFollowing,
            'isRestricted' => $isRestricted,
            'showActivity' => $showActivity,
            'followersCount' => $followersCount,
            'followingCount' => $followingCount,
            'reviews' => $reviews,
            'lists' => $lists,
            'tasteMatch' => $tasteMatch,
            'badges' => $badges,
            'heatmap' => $heatmap,
        ]);
    }
}
