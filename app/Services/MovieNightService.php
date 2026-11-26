<?php

namespace App\Services;

use App\Events\MemberInvitedToMovieNight;
use App\Events\MovieNightCancelled;
use App\Events\MovieNightResponseChanged;
use App\Models\MovieNight;
use App\Models\MovieNightParticipant;
use App\Models\User;
use App\Support\MovieNightStatus;
use App\Support\ParticipantResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Movie night creation, lists and invitations. */
class MovieNightService
{
    public const TABS = ['hosting', 'invited', 'past'];

    public const PER_PAGE = 10;

    /** Create the night and store the host as an accepted participant, both or nothing (FR-1, BR-3). */
    public function create(User $host, array $data): MovieNight
    {
        return DB::transaction(function () use ($host, $data) {
            // host_user_id is set by the relation, never from the request (NFR-2).
            $night = $host->hostedMovieNights()->create([
                ...$this->fields($data),
                'status' => MovieNightStatus::PLANNING,
            ]);

            $night->participants()->create([
                'user_id' => $host->id,
                'response' => ParticipantResponse::ACCEPTED,
                'responded_at' => now(),
            ]);

            return $night;
        });
    }

    public function update(MovieNight $night, array $data): MovieNight
    {
        $night->update($this->fields($data));

        return $night;
    }

    /** The night stays visible as "Cancelled" (FR-4). */
    public function cancel(MovieNight $night, User $cancelledBy): MovieNight
    {
        $night->forceFill([
            'status' => MovieNightStatus::CANCELLED,
            'cancelled_at' => now(),
        ])->save();

        MovieNightCancelled::dispatch($night, $cancelledBy);

        return $night;
    }

    /** Followers and following in one subquery, without loading each relation into memory. */
    public function eligibleMembersQuery(User $host): Builder
    {
        $ids = DB::table('user_follows')->select('following_id as id')
            ->where('follower_id', $host->id)
            ->union(
                DB::table('user_follows')->select('follower_id as id')
                    ->where('following_id', $host->id)
            );

        return User::query()
            ->whereIn('users.id', $ids)
            ->where('users.id', '<>', $host->id)
            ->where('users.is_blocked', false);
    }

    public function eligibleInvitees(MovieNight $night, User $host, string $search = ''): Collection
    {
        return $this->eligibleMembersQuery($host)
            ->whereNotIn('users.id', MovieNightParticipant::query()
                ->select('user_id')->where('movie_night_id', $night->id))
            ->when($search !== '', fn (Builder $query) => $query->where('users.name', 'like', '%'.$search.'%'))
            ->orderBy('users.name')->orderBy('users.id')
            ->limit(50)->get(['users.id', 'users.name', 'users.avatar_path']);
    }

    public function invite(MovieNight $night, User $host, array $ids): int
    {
        $created = DB::transaction(function () use ($night, $host, $ids) {
            $this->assertOpen($night->fresh());
            $participants = [];

            foreach ($ids as $id) {
                $participant = $night->participants()->firstOrCreate(
                    ['user_id' => $id],
                    ['response' => ParticipantResponse::PENDING, 'invited_by' => $host->id]
                );

                if ($participant->wasRecentlyCreated) {
                    $participants[] = $participant;
                }
            }

            return $participants;
        });

        foreach ($created as $participant) {
            MemberInvitedToMovieNight::dispatch($participant);
        }

        return count($created);
    }

    public function respond(MovieNight $night, User $user, string $response): void
    {
        $participant = DB::transaction(function () use ($night, $user, $response) {
            $this->assertOpen($night->fresh());
            $participant = $night->participants()->where('user_id', $user->id)->firstOrFail();
            $participant->update(['response' => $response, 'responded_at' => now()]);

            return $participant;
        });

        MovieNightResponseChanged::dispatch($participant);
    }

    public function removeInvitee(MovieNight $night, MovieNightParticipant $participant): void
    {
        DB::transaction(function () use ($night, $participant) {
            $this->assertOpen($night->fresh());
            $participant->delete();
        });
    }

    private function assertOpen(MovieNight $night): void
    {
        if (! in_array($night->status, MovieNightStatus::EDITABLE, true) || $night->hasStarted()) {
            throw ValidationException::withMessages([
                'night' => __('This movie night has started or is no longer open for invitations and replies.'),
            ]);
        }
    }

    /** One page of a tab on /movie-nights, with host, selected movie and participant count eager-loaded (NFR-3). */
    public function tab(User $user, string $tab): LengthAwarePaginator
    {
        $query = match ($tab) {
            'invited' => MovieNight::query()
                ->whereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id))
                ->where('host_user_id', '<>', $user->id)
                ->upcoming()
                ->orderBy('starts_at'),
            'past' => MovieNight::query()
                ->visibleTo($user)
                ->past()
                ->orderByDesc('starts_at'),
            default => $user->hostedMovieNights()->getQuery()
                ->upcoming()
                ->orderBy('starts_at'),
        };

        return $query->with(['host:id,name', 'selectedMovie:id,title,tmdb_id'])
            ->withCount('participants')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** Only the form fields; empty optional fields are stored as null. */
    private function fields(array $data): array
    {
        return [
            'title' => $data['title'],
            'starts_at' => $data['starts_at'],
            'location' => ($data['location'] ?? null) ?: null,
            'meeting_url' => ($data['meeting_url'] ?? null) ?: null,
            'description' => ($data['description'] ?? null) ?: null,
        ];
    }
}
