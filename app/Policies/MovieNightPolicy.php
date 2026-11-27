<?php

namespace App\Policies;

use App\Models\MovieNight;
use App\Models\MovieNightParticipant;
use App\Models\User;
use App\Support\MovieNightStatus;
use Illuminate\Auth\Access\Response;

/**
 * Who can see and change a movie night (S3-02).
 * Laravel finds this policy automatically because it is named after the MovieNight model.
 */
class MovieNightPolicy
{
    /** The host, a participant or an admin (FR-8). */
    public function view(User $user, MovieNight $night): bool
    {
        return $this->isHost($user, $night)
            || $user->isAdmin()
            || $this->takesPart($user, $night);
    }

    /** Only the host, while the night is planning or voting and has not started (FR-3, FR-5). */
    public function update(User $user, MovieNight $night): Response
    {
        if (! $this->isHost($user, $night)) {
            return Response::deny(__('Only the host can change this movie night.'));
        }

        if (! in_array($night->status, MovieNightStatus::EDITABLE, true) || $night->hasStarted()) {
            return Response::deny(__('This movie night can no longer be edited.'));
        }

        return Response::allow();
    }

    /** Only the host, once, before the night starts (FR-4, FR-5). */
    public function cancel(User $user, MovieNight $night): Response
    {
        if (! $this->isHost($user, $night)) {
            return Response::deny(__('Only the host can cancel this movie night.'));
        }

        if ($night->isCancelled() || $night->hasStarted()) {
            return Response::deny(__('This movie night can no longer be cancelled.'));
        }

        return Response::allow();
    }

    /** Ownership is a 403; a closed night is handled as a form error by the service. */
    public function invite(User $user, MovieNight $night): bool
    {
        return $this->isHost($user, $night);
    }

    public function respond(User $user, MovieNight $night): bool
    {
        return ! $this->isHost($user, $night)
            && $this->takesPart($user, $night);
    }

    public function propose(User $user, MovieNight $night): bool
    {
        return $this->takesPart($user, $night, ['accepted', 'maybe']);
    }

    public function vote(User $user, MovieNight $night): bool
    {
        return $this->propose($user, $night);
    }

    public function manageVoting(User $user, MovieNight $night): bool
    {
        return $this->isHost($user, $night);
    }

    private function isHost(User $user, MovieNight $night): bool
    {
        return (int) $night->host_user_id === $user->id;
    }

    /**
     * Is the user a participant, optionally with one of the given responses?
     * The night page has already loaded the participants, so its buttons (respond, propose,
     * vote) are decided from that list; everywhere else it is one exists() query.
     *
     * @param  array<int, string>|null  $responses
     */
    private function takesPart(User $user, MovieNight $night, ?array $responses = null): bool
    {
        if ($night->relationLoaded('participants')) {
            return $night->participants->contains(
                fn (MovieNightParticipant $participant) => (int) $participant->user_id === $user->id
                    && ($responses === null || in_array($participant->response, $responses, true))
            );
        }

        return $night->participants()
            ->where('user_id', $user->id)
            ->when($responses !== null, fn ($query) => $query->whereIn('response', $responses))
            ->exists();
    }
}
