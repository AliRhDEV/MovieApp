<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Http\Requests\CastVoteRequest;
use App\Http\Requests\CloseVotingRequest;
use App\Http\Requests\OpenVotingRequest;
use App\Http\Requests\ProposeCandidateRequest;
use App\Models\MovieNight;
use App\Models\MovieNightCandidate;
use App\Services\LocalMovieService;
use App\Services\MovieNightVotingService;
use App\Support\MovieNightStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class MovieNightVotingController extends Controller
{
    public function __construct(private MovieNightVotingService $voting) {}

    public function propose(ProposeCandidateRequest $request, MovieNight $night, LocalMovieService $movies): RedirectResponse
    {
        if ($night->status !== MovieNightStatus::PLANNING || $night->hasStarted()) {
            return back()->withErrors(['night' => __('This movie night is no longer open for that action.')]);
        }

        $tmdbId = (int) $request->validated('tmdb_id');
        try {
            $movie = $movies->findOrCreate($tmdbId);
        } catch (TmdbMovieNotFoundException $e) {
            return back()->withErrors(['tmdb_id' => __('This movie could not be found.')]);
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return back()->withErrors(['tmdb_id' => __('Movie details are temporarily unavailable.')]);
        }

        $this->voting->propose($night, $request->user(), $movie);

        return redirect()->route('movie-nights.show', $night)->with('status', __('Movie proposed.'));
    }

    public function removeCandidate(MovieNight $night, MovieNightCandidate $candidate): RedirectResponse
    {
        Gate::authorize('view', $night);
        abort_unless((int) $candidate->movie_night_id === $night->id, 404);
        abort_unless(auth()->id() === $night->host_user_id || auth()->id() === $candidate->proposed_by, 403);

        $this->voting->removeCandidate($night, $candidate);

        return redirect()->route('movie-nights.show', $night)->with('status', __('Candidate removed.'));
    }

    public function open(OpenVotingRequest $request, MovieNight $night): RedirectResponse
    {
        $this->voting->open($night, $request->validated('voting_closes_at'));

        return redirect()->route('movie-nights.show', $night)->with('status', __('Voting is open.'));
    }

    public function vote(CastVoteRequest $request, MovieNight $night): RedirectResponse
    {
        $this->voting->vote($night, $request->user(), (int) $request->validated('candidate_id'));

        return redirect()->route('movie-nights.show', $night)->with('status', __('Vote saved.'));
    }

    public function removeVote(MovieNight $night): RedirectResponse
    {
        Gate::authorize('vote', $night);
        $this->voting->removeVote($night, auth()->user());

        return redirect()->route('movie-nights.show', $night)->with('status', __('Vote removed.'));
    }

    public function close(CloseVotingRequest $request, MovieNight $night): RedirectResponse
    {
        $winner = $this->voting->close($night, $request->validated('winner_candidate_id'));

        return redirect()->route('movie-nights.show', $night)
            ->with('status', __('We are watching :title.', ['title' => $winner->movie->title]));
    }
}
