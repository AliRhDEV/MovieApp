<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    /** Show a user's public profile, respecting their privacy settings. */
    public function show(Request $request, User $user): View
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

        if (! $isRestricted) {
            $user->loadCount(['followers', 'following']);
        }

        if ($showActivity) {
            // Reviews hidden by a moderator (is_hidden) never appear on a profile.
            $reviews = $user->reviews()
                ->where('is_hidden', false)
                ->with('movie')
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
            'reviews' => $reviews,
            'lists' => $lists,
        ]);
    }
}