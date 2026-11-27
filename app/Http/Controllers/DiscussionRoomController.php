<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Http\Requests\AddRoomMembersRequest;
use App\Http\Requests\StoreDiscussionRoomRequest;
use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Services\DiscussionService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

/** Discussion rooms: list, create, open, join, leave and add members (S3-11). */
class DiscussionRoomController extends Controller
{
    public function __construct(private DiscussionService $discussions) {}

    /** My rooms, or (with ?movie=) every room of one movie that I can see. */
    public function index(Request $request): View
    {
        $validated = $request->validate(['movie' => ['nullable', 'integer', 'min:1']]);
        $user = $request->user();
        $movie = isset($validated['movie']) ? Movie::where('tmdb_id', $validated['movie'])->first() : null;

        $rooms = $movie
            ? $this->discussions->visibleRooms($user)->where('movie_id', $movie->id)
            : DiscussionRoom::whereHas('members', fn ($members) => $members->where('users.id', $user->id));

        $rooms = $rooms->with('movie:id,tmdb_id,title')
            ->withCount([
                'members',
                'messages' => fn ($query) => $query->when(
                    ! $request->user()->isAdmin(),
                    fn ($query) => $query->where('is_hidden', false)
                ),
            ])
            ->orderByRaw(DiscussionService::ACTIVITY_ORDER)
            ->paginate(15)
            ->withQueryString();

        return view('discussions.index', compact('rooms', 'movie'));
    }

    /** Create a room from a movie page; {id} is the TMDB id, like /movies/{id}. */
    public function store(StoreDiscussionRoomRequest $request, int $id): RedirectResponse
    {
        try {
            $room = $this->discussions->createRoom(
                $request->user(),
                $id,
                $request->validated('name'),
                $request->boolean('is_public'),
            );
        } catch (TmdbMovieNotFoundException) {
            return back()->with('discussion_error', __('This movie could not be found.'));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return back()->with('discussion_error', __('The room could not be created right now. Please try again later.'));
        }

        return redirect()
            ->route('discussions.show', $room)
            ->with('status', __('Room ":name" created.', ['name' => $room->name]));
    }

    /** The room page: the latest 50 messages, or the 50 before ?before=. */
    public function show(Request $request, DiscussionRoom $room): View
    {
        Gate::authorize('view', $room);

        $validated = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);
        $user = $request->user();

        [$messages, $hasOlder] = $this->discussions->pageOfMessages($room, $validated['before'] ?? null);

        $room->load('movie:id,tmdb_id,title', 'creator:id,name')->loadCount('members');

        return view('discussions.show', [
            'room' => $room,
            'messages' => $messages,
            'hasOlder' => $hasOlder,
            'isMember' => $this->discussions->isMember($room, $user),
            'canPost' => Gate::allows('post', $room),
            'candidates' => Gate::allows('manageMembers', $room)
                ? $this->discussions->memberCandidates($room, $user)
                : collect(),
            // Polling only makes sense on the newest page.
            'isLatestPage' => ! isset($validated['before']),
        ]);
    }

    public function join(Request $request, DiscussionRoom $room): RedirectResponse
    {
        Gate::authorize('join', $room);

        $this->discussions->join($room, $request->user());

        return redirect()
            ->route('discussions.show', $room)
            ->with('status', __('You joined ":name".', ['name' => $room->name]));
    }

    public function leave(Request $request, DiscussionRoom $room): RedirectResponse
    {
        Gate::authorize('leave', $room);

        $this->discussions->leave($room, $request->user());

        return redirect()
            ->route('discussions.index')
            ->with('status', __('You left ":name".', ['name' => $room->name]));
    }

    public function addMembers(AddRoomMembersRequest $request, DiscussionRoom $room): RedirectResponse
    {
        Gate::authorize('manageMembers', $room);

        $result = $this->discussions->addMembers($room, $request->user(), $request->validated('user_ids'));

        $message = $result['added'] === []
            ? __('No members were added.')
            : __('Added :names.', ['names' => implode(', ', $result['added'])]);

        if ($result['refused'] > 0) {
            $message .= ' '.__('You can only add members you follow or who follow you.');
        }

        return back()->with('status', $message);
    }
}
