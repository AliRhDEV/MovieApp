<?php

namespace App\Http\Controllers;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Services\DiscussionModerationService;
use App\Services\DiscussionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDiscussionController extends Controller
{
    public function __construct(private DiscussionModerationService $moderation) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:all,open,closed'],
            'visibility' => ['nullable', 'in:all,public,private'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $status = $validated['status'] ?? 'all';
        $visibility = $validated['visibility'] ?? 'all';
        $search = trim($validated['q'] ?? '');
        $pattern = '%'.$search.'%';

        $rooms = DiscussionRoom::query()
            ->with(['movie', 'creator', 'closer'])
            ->withCount([
                'members',
                'messages',
                'messages as hidden_messages_count' => fn ($query) => $query->where('is_hidden', true),
            ])
            ->when($status === 'open', fn ($query) => $query->whereNull('closed_at'))
            ->when($status === 'closed', fn ($query) => $query->whereNotNull('closed_at'))
            ->when($visibility !== 'all', fn ($query) => $query->where('is_public', $visibility === 'public'))
            ->when($search !== '', function ($query) use ($pattern) {
                $query->where(function ($query) use ($pattern) {
                    $query->where('name', 'like', $pattern)
                        ->orWhereHas('movie', fn ($movie) => $movie->where('title', 'like', $pattern))
                        ->orWhereHas('creator', fn ($creator) => $creator->where('name', 'like', $pattern));
                });
            })
            ->orderByRaw(DiscussionService::ACTIVITY_ORDER)
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $totals = DiscussionRoom::query()
            ->selectRaw('COUNT(*) AS all_rooms, COUNT(CASE WHEN closed_at IS NULL THEN 1 END) AS open_rooms')
            ->first();

        $all = (int) $totals->all_rooms;
        $open = (int) $totals->open_rooms;

        return view('admin.discussions.index', [
            'rooms' => $rooms,
            'status' => $status,
            'visibility' => $visibility,
            'search' => $search,
            'counts' => ['all' => $all, 'open' => $open, 'closed' => $all - $open],
        ]);
    }

    public function show(Request $request, DiscussionRoom $room): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim($validated['q'] ?? '');
        $pattern = '%'.$search.'%';

        $room->load(['movie', 'creator', 'closer']);

        $messages = $room->messages()
            ->with(['user', 'hider'])
            ->when($search !== '', function ($query) use ($pattern) {
                $query->where(function ($query) use ($pattern) {
                    $query->where('body', 'like', $pattern)
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $pattern));
                });
            })
            ->latest()
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.discussions.show', [
            'room' => $room,
            'messages' => $messages,
            'search' => $search,
        ]);
    }

    public function hide(Request $request, DiscussionMessage $message): RedirectResponse
    {
        $this->moderation->setMessageHidden($message, $request->user(), true);

        return back()->with('status', __('The message has been hidden.'));
    }

    public function restore(Request $request, DiscussionMessage $message): RedirectResponse
    {
        $this->moderation->setMessageHidden($message, $request->user(), false);

        return back()->with('status', __('The message is visible again.'));
    }

    public function close(Request $request, DiscussionRoom $room): RedirectResponse
    {
        $this->moderation->setRoomClosed($room, $request->user(), true);

        return back()->with('status', __('The room has been closed.'));
    }

    public function reopen(Request $request, DiscussionRoom $room): RedirectResponse
    {
        $this->moderation->setRoomClosed($room, $request->user(), false);

        return back()->with('status', __('The room has been reopened.'));
    }
}
