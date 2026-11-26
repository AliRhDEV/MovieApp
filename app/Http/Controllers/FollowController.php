<?php

namespace App\Http\Controllers;

use App\Events\BadgeActivityOccurred;
use App\Models\User;
use App\Notifications\NewFollowerNotification;
use App\Services\FollowSuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    /** Pages a follow button may send the member back to (S3-24). Anything else goes to the profile. */
    private const RETURN_ROUTES = [
        'feed' => 'feed.index',
        'suggestions' => 'users.suggestions',
    ];

    public function __construct(private FollowSuggestionService $suggestions) {}

    /** Follow a member. Following someone twice is harmless. */
    public function store(Request $request, User $user): RedirectResponse
    {
        $viewer = $request->user();

        if ($viewer->is($user)) {
            return $this->backToProfile($user)
                ->with('error', __('You cannot follow yourself.'));
        }

        // Blocked accounts cannot gain new followers.
        abort_if($user->is_blocked, 404);

        $result = $viewer->following()->syncWithoutDetaching([$user->id]);

        // Notify only on a new follow, so following twice does not notify twice (S2-38).
        if (! empty($result['attached'])) {
            $user->notify(new NewFollowerNotification($viewer));
            event(new BadgeActivityOccurred($user->id, 'follower'));
        }

        // The member's suggestions change as soon as they follow someone (S3-24 BR-2).
        $this->suggestions->forget($viewer->id);

        return $this->redirectAfter($request, $user)
            ->with('status', __('You are now following :name.', ['name' => $user->name]));
    }

    /** Stop following a member. Unfollowing someone you do not follow is harmless. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->user()->following()->detach($user->id);
        $this->suggestions->forget($request->user()->id);

        return $this->redirectAfter($request, $user)
            ->with('status', __('You unfollowed :name.', ['name' => $user->name]));
    }

    /** Back to the feed or the suggestions page when the button says so, otherwise to the profile. */
    private function redirectAfter(Request $request, User $user): RedirectResponse
    {
        $route = self::RETURN_ROUTES[$request->input('return')] ?? null;

        return $route ? redirect()->route($route) : $this->backToProfile($user);
    }

    private function backToProfile(User $user): RedirectResponse
    {
        return redirect()->route('users.show', ['user' => $user->id]);
    }
}
