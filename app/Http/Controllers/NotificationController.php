<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** In-app notifications page (S2-38). Every query starts from the signed-in user. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // $user->notifications() only ever returns this user's own notifications.
        $notifications = $user->notifications()->latest()->paginate(20);
        $unreadCount = $user->unreadNotifications()->count();
        $activeActorIds = User::query()
            ->whereIn('id', $notifications->getCollection()->pluck('data.actor_id')->filter()->unique())
            ->pluck('id')->all();

        return view('notifications.index', compact('notifications', 'unreadCount', 'activeActorIds'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        // Only this user's unread notifications are touched.
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()
            ->route('notifications.index')
            ->with('status', 'All notifications marked as read.');
    }
}
