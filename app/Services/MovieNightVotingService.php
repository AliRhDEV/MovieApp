<?php

namespace App\Services;

use App\Events\MovieNightConfirmed;
use App\Events\MovieNightVotingOpened;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Models\MovieNightCandidate;
use App\Models\MovieNightVote;
use App\Models\User;
use App\Support\MovieNightStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovieNightVotingService
{
    public function results(MovieNight $night): Collection
    {
        return $night->candidates()->with(['movie', 'proposer'])
            ->withCount('votes')->orderByDesc('votes_count')->orderBy('id')->get();
    }

    public function propose(MovieNight $night, User $user, Movie $movie): MovieNightCandidate
    {
        return DB::transaction(function () use ($night, $user, $movie) {
            $this->lockedNight($night);
            $this->assertStatus($night, MovieNightStatus::PLANNING);
            if ($night->candidates()->where('movie_id', $movie->id)->exists()) {
                throw ValidationException::withMessages(['tmdb_id' => __('This movie is already proposed.')]);
            }
            if ($night->candidates()->count() >= 8) {
                throw ValidationException::withMessages(['tmdb_id' => __('This movie night already has eight candidates.')]);
            }
            if ($night->candidates()->where('proposed_by', $user->id)->count() >= 2) {
                throw ValidationException::withMessages(['tmdb_id' => __('You can propose at most two movies.')]);
            }

            return $night->candidates()->create(['movie_id' => $movie->id, 'proposed_by' => $user->id]);
        });
    }

    public function removeCandidate(MovieNight $night, MovieNightCandidate $candidate): void
    {
        DB::transaction(function () use ($night, $candidate) {
            $this->lockedNight($night);
            $this->assertStatus($night, MovieNightStatus::PLANNING);
            $candidate->delete(); // Vote rows are removed by their foreign key.
        });
    }

    public function open(MovieNight $night, ?string $closesAt): void
    {
        DB::transaction(function () use ($night, $closesAt) {
            $this->lockedNight($night);
            $this->assertStatus($night, MovieNightStatus::PLANNING);
            if ($night->candidates()->count() < 2) {
                throw ValidationException::withMessages(['night' => __('Add at least two movies before opening the vote.')]);
            }
            $night->update([
                'status' => MovieNightStatus::VOTING,
                'voting_closes_at' => $closesAt,
            ]);
        });

        MovieNightVotingOpened::dispatch($night);
    }

    public function vote(MovieNight $night, User $user, int $candidateId): void
    {
        DB::transaction(function () use ($night, $user, $candidateId) {
            $this->lockedNight($night);
            $this->assertVotingOpen($night);
            $candidate = $night->candidates()->whereKey($candidateId)->first();
            if (! $candidate) {
                throw ValidationException::withMessages(['candidate_id' => __('Choose a movie from this night.')]);
            }
            $participant = $night->participants()->where('user_id', $user->id)
                ->whereIn('response', ['accepted', 'maybe'])->firstOrFail();

            MovieNightVote::updateOrCreate(
                ['movie_night_participant_id' => $participant->id],
                ['movie_night_candidate_id' => $candidate->id]
            );
        });
    }

    public function removeVote(MovieNight $night, User $user): void
    {
        DB::transaction(function () use ($night, $user) {
            $this->lockedNight($night);
            $this->assertVotingOpen($night);
            $participant = $night->participants()->where('user_id', $user->id)->firstOrFail();
            $participant->vote()->delete();
        });
    }

    public function close(MovieNight $night, ?int $winnerId): MovieNightCandidate
    {
        $winner = DB::transaction(function () use ($night, $winnerId) {
            $this->lockedNight($night);
            $this->assertStatus($night, MovieNightStatus::VOTING);
            $candidates = $this->results($night);
            if ($candidates->isEmpty()) {
                throw ValidationException::withMessages(['night' => __('Add a candidate before closing the vote.')]);
            }
            $max = $candidates->max('votes_count');
            $tied = $candidates->where('votes_count', $max);

            if ($tied->count() === 1) {
                $winner = $tied->first();
            } else {
                $winner = $tied->firstWhere('id', $winnerId);
                if (! $winner) {
                    throw ValidationException::withMessages([
                        'winner_candidate_id' => __('Choose one of the tied movies.'),
                    ]);
                }
            }

            $night->update([
                'selected_movie_id' => $winner->movie_id,
                'status' => MovieNightStatus::CONFIRMED,
            ]);

            return $winner;
        });

        MovieNightConfirmed::dispatch($night);

        return $winner;
    }

    private function lockedNight(MovieNight $night): void
    {
        $night->setRawAttributes(MovieNight::query()->lockForUpdate()->findOrFail($night->id)->getAttributes(), true);
        $night->syncOriginal();
    }

    private function assertStatus(MovieNight $night, string $expected): void
    {
        if ($night->status !== $expected || $night->hasStarted()) {
            throw ValidationException::withMessages(['night' => __('This movie night is no longer open for that action.')]);
        }
    }

    private function assertVotingOpen(MovieNight $night): void
    {
        $this->assertStatus($night, MovieNightStatus::VOTING);
        if ($night->voting_closes_at?->isPast()) {
            throw ValidationException::withMessages(['night' => __('Voting is closed.')]);
        }
    }
}
