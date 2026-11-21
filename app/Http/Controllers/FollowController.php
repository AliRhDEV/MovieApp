<?php

namespace App\Http\Controllers;

use App\Events\BadgeActivityOccurred;
use App\Models\User;
use App\Notifications\NewFollowerNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    /** Follow a member. Following someone twice is harmless. */
    public function store(Request $request, User $user): RedirectResponse
    {
        $viewer = $request->user();

        if ($viewer->is($user)) {
            return $this->backToProfile($user)
                ->with('error', 'You cannot follow yourself.');
        }

        // Blocked accounts cannot gain new followers.
        abort_if($user->is_blocked, 404);

        $result = $viewer->following()->syncWithoutDetaching([$user->id]);

        // Notify only on a new follow, so following twice does not notify twice (S2-38).
        if (! empty($result['attached'])) {
            $user->notify(new NewFollowerNotification($viewer));
            event(new BadgeActivityOccurred($user->id, 'follower'));
        }

        return $this->backToProfile($user)
            ->with('status', "You are now following {$user->name}.");
    }

    /** Stop following a member. Unfollowing someone you do not follow is harmless. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->user()->following()->detach($user->id);

        return $this->backToProfile($user)
            ->with('status', "You unfollowed {$user->name}.");
    }

    private function backToProfile(User $user): RedirectResponse
    {
        return redirect()->route('users.show', ['user' => $user->id]);
    }
}
