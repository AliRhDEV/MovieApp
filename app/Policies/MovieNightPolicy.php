<?php

namespace App\Policies;

use App\Models\MovieNight;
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
            || $night->participants()->where('user_id', $user->id)->exists();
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
            && $night->participants()->where('user_id', $user->id)->exists();
    }

    public function propose(User $user, MovieNight $night): bool
    {
        return $night->participants()->where('user_id', $user->id)
            ->whereIn('response', ['accepted', 'maybe'])->exists();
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
}
