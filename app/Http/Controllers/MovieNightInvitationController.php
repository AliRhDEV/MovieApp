<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteMembersRequest;
use App\Http\Requests\RespondToMovieNightRequest;
use App\Models\MovieNight;
use App\Models\MovieNightParticipant;
use App\Services\MovieNightService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class MovieNightInvitationController extends Controller
{
    public function __construct(private MovieNightService $nights) {}

    public function store(InviteMembersRequest $request, MovieNight $night): RedirectResponse
    {
        $count = $this->nights->invite($night, $request->user(), $request->validated('user_ids'));

        return redirect()->route('movie-nights.show', $night)
            ->with('status', trans_choice(':count member invited.|:count members invited.', $count));
    }

    public function respond(RespondToMovieNightRequest $request, MovieNight $night): RedirectResponse
    {
        $this->nights->respond($night, $request->user(), $request->validated('response'));

        return redirect()->route('movie-nights.show', $night)
            ->with('status', match ($request->validated('response')) {
                'accepted' => __('You are going.'),
                'maybe' => __('You might go.'),
                default => __("You can't go."),
            });
    }

    public function destroy(MovieNight $night, MovieNightParticipant $participant): RedirectResponse
    {
        Gate::authorize('invite', $night);

        // Scoped binding checks this too, but never trust an unscoped route.
        abort_unless((int) $participant->movie_night_id === $night->id, 404);
        abort_if((int) $participant->user_id === (int) $night->host_user_id, 403);

        $this->nights->removeInvitee($night, $participant);

        return redirect()->route('movie-nights.show', $night)
            ->with('status', __('Member removed from this movie night.'));
    }
}
