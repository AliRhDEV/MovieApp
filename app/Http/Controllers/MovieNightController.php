<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMovieNightRequest;
use App\Http\Requests\UpdateMovieNightRequest;
use App\Models\MovieNight;
use App\Services\MovieApiService;
use App\Services\MovieNightService;
use App\Services\MovieNightVotingService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use App\Support\MovieNightStatus;
use App\Support\ParticipantResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/** Movie nights: list, create, show, edit and cancel (S3-02). Rules live in MovieNightPolicy. */
class MovieNightController extends Controller
{
    public function __construct(private MovieNightService $nights) {}

    /** Three tabs: Hosting, Invited, Past (FR-6). */
    public function index(Request $request): View
    {
        $validated = $request->validate(['tab' => ['nullable', Rule::in(MovieNightService::TABS)]]);
        $tab = $validated['tab'] ?? 'hosting';

        return view('movie-nights.index', [
            'tab' => $tab,
            'nights' => $this->nights->tab($request->user(), $tab),
        ]);
    }

    public function create(): View
    {
        return view('movie-nights.create', ['night' => new MovieNight]);
    }

    public function store(StoreMovieNightRequest $request): RedirectResponse
    {
        $night = $this->nights->create($request->user(), $request->validated());

        return redirect()
            ->route('movie-nights.show', $night)
            ->with('status', 'Movie night created.');
    }

    public function show(Request $request, MovieNight $night, MovieNightVotingService $voting, MovieApiService $movieApi): View
    {
        Gate::authorize('view', $night);

        $validated = $request->validate([
            'invite_q' => ['nullable', 'string', 'max:50'],
            'movie_q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = $validated['invite_q'] ?? '';
        $movieSearch = trim($validated['movie_q'] ?? '');

        $night->load(['host:id,name,avatar_path', 'selectedMovie:id,title,tmdb_id,runtime', 'participants.user:id,name,avatar_path', 'participants.vote']);

        $invitees = Gate::allows('invite', $night) && in_array($night->status, MovieNightStatus::EDITABLE, true) && ! $night->hasStarted()
            ? $this->nights->eligibleInvitees($night, $request->user(), $search)
            : collect();

        // Who may export this night to their own calendar (S3-19 FR-1): host, admin, or an accepted/maybe participant.
        $user = $request->user();
        $participant = $night->participants->firstWhere('user_id', $user->id);
        $canExportCalendar = (int) $night->host_user_id === $user->id
            || $user->isAdmin()
            || ($participant && in_array($participant->response, [ParticipantResponse::ACCEPTED, ParticipantResponse::MAYBE], true));

        // Has this member exported before the last change to the night (S3-19 FR-7)?
        $calendarOutOfDate = $canExportCalendar && $night->calendarSyncEvents()
            ->where('user_id', $user->id)
            ->where('updated_at', '<', $night->updated_at)
            ->exists();

        $candidates = $voting->results($night);
        $myVote = $night->participants->firstWhere('user_id', $request->user()->id)?->vote?->movie_night_candidate_id;
        $movieResults = [];
        $movieSearchError = null;
        if ($movieSearch !== '' && Gate::allows('propose', $night) && $night->status === MovieNightStatus::PLANNING && ! $night->hasStarted()) {
            try {
                $movieResults = array_slice($movieApi->searchMovies($movieSearch)['results'] ?? [], 0, 10);
            } catch (ConnectionException | RequestException | RuntimeException $e) {
                report($e);
                $movieSearchError = 'Movie search is temporarily unavailable.';
            }
        }

        return view('movie-nights.show', compact(
            'night', 'invitees', 'search', 'canExportCalendar', 'calendarOutOfDate',
            'candidates', 'myVote', 'movieSearch', 'movieResults', 'movieSearchError'
        ));
    }

    public function edit(MovieNight $night): View
    {
        Gate::authorize('update', $night);

        return view('movie-nights.edit', compact('night'));
    }

    public function update(UpdateMovieNightRequest $request, MovieNight $night): RedirectResponse
    {
        Gate::authorize('update', $night);

        $this->nights->update($night, $request->validated());

        return redirect()
            ->route('movie-nights.show', $night)
            ->with('status', 'Movie night updated.');
    }

    /** Needs the confirmation checkbox from the <details> form (FR-4, UI-3). */
    public function cancel(Request $request, MovieNight $night): RedirectResponse
    {
        Gate::authorize('cancel', $night);

        $request->validate(
            ['confirm_cancel' => ['accepted']],
            ['confirm_cancel.accepted' => 'Tick the box to confirm the cancellation.'],
        );

        $this->nights->cancel($night);

        return redirect()
            ->route('movie-nights.show', $night)
            ->with('status', 'Movie night cancelled.');
    }
}
