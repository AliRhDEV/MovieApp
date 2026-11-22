<?php

namespace App\Services;

use App\Models\MovieNight;
use App\Models\User;
use App\Support\MovieNightStatus;
use App\Support\ParticipantResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Create, edit, cancel and list movie nights (S3-02). Invitations and votes come in S3-07 and S3-08. */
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
    public function cancel(MovieNight $night): MovieNight
    {
        $night->forceFill([
            'status' => MovieNightStatus::CANCELLED,
            'cancelled_at' => now(),
        ])->save();

        return $night;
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
