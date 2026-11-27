<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/** In-app notifications page (S2-38). Every query starts from the signed-in user. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // $user->notifications() only ever returns this user's own notifications.
        $notifications = $user->notifications()->latest()->paginate(20);
        $unreadCount = $user->unreadNotificationsCount();
        $actorIds = $notifications->getCollection()->pluck('data.actor_id')->filter()->unique();
        // No actors on this page (e.g. only badge notifications): nothing to look up.
        $activeActorIds = $actorIds->isEmpty()
            ? []
            : User::query()->whereIn('id', $actorIds)->pluck('id')->all();

        return view('notifications.index', compact('notifications', 'unreadCount', 'activeActorIds'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        // Only this user's unread notifications are touched.
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()
            ->route('notifications.index')
            ->with('status', __('All notifications marked as read.'));
    }

    /** Mark one notification read and send the member to what it is about (S3-18 FR-9). */
    public function open(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $notification->notifiable_type === $user->getMorphClass() && (int) $notification->notifiable_id === $user->id,
            404
        );

        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }
}
