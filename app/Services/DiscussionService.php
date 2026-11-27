<?php

namespace App\Services;

use App\Events\DiscussionMessagePosted;
use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Rooms, members and messages of the movie discussions (S3-11). */
class DiscussionService
{
    /** How many messages the room page and one poll return at most. */
    public const PAGE_SIZE = 50;

    /** How many rooms the Discussions section of a movie page lists. */
    public const ROOMS_ON_MOVIE_PAGE = 5;

    /** Newest activity first; a room without messages counts from its creation. */
    public const ACTIVITY_ORDER = 'COALESCE(discussion_rooms.last_message_at, discussion_rooms.created_at) DESC';

    public function __construct(private LocalMovieService $localMovies) {}

    /** Rooms the user may see: public ones and private ones they belong to. Admins see every room. */
    public function visibleRooms(User $user): Builder
    {
        return DiscussionRoom::query()->when(! $user->isAdmin(), fn (Builder $query) => $query->where(
            fn (Builder $query) => $query->where('is_public', true)
                ->orWhereHas('members', fn (Builder $members) => $members->where('users.id', $user->id))
        ));
    }

    /** The rooms of one movie shown on its page, with message and member counts. */
    public function roomsForMovie(Movie $movie, User $user, int $limit = self::ROOMS_ON_MOVIE_PAGE): Collection
    {
        return $this->visibleRooms($user)
            ->where('movie_id', $movie->id)
            ->withCount([
                'members',
                'messages' => fn ($query) => $query->when(
                    ! $user->isAdmin(),
                    fn ($query) => $query->where('is_hidden', false)
                ),
            ])
            ->orderByRaw(self::ACTIVITY_ORDER)
            ->limit($limit)
            ->get();
    }

    /** Create a room for a TMDB movie; the creator is its first member. */
    public function createRoom(User $user, int $tmdbId, string $name, bool $isPublic): DiscussionRoom
    {
        // Saves the movie locally the first time (may throw TmdbMovieNotFoundException).
        $movie = $this->localMovies->findOrCreate($tmdbId);

        return DB::transaction(function () use ($user, $movie, $name, $isPublic) {
            $room = new DiscussionRoom([
                'movie_id' => $movie->id,
                'name' => $name,
                'is_public' => $isPublic,
            ]);
            $room->creator()->associate($user);
            $room->save();

            $room->members()->attach($user->id);
            $room->forgetMemberChecks();

            return $room;
        });
    }

    public function isMember(DiscussionRoom $room, User $user): bool
    {
        return $room->hasMember($user);
    }

    /** Join a room; joining twice changes nothing. */
    public function join(DiscussionRoom $room, User $user): void
    {
        $room->members()->syncWithoutDetaching([$user->id]);
        $room->forgetMemberChecks();
    }

    public function leave(DiscussionRoom $room, User $user): void
    {
        $room->members()->detach($user->id);
        $room->forgetMemberChecks();
    }

    /** People the owner may add: members they follow or who follow them, not yet in the room. */
    public function memberCandidates(DiscussionRoom $room, User $owner): Collection
    {
        $ids = $this->followNetworkIds($owner);

        return User::query()
            ->whereIn('id', $ids)
            ->whereDoesntHave('discussionRoomMemberships', fn (Builder $query) => $query->whereKey($room->id))
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name']);
    }

    /**
     * Add members to a private room. Only people the owner follows or who follow the owner are added.
     *
     * @param  array<int, int>  $userIds
     * @return array{added: array<int, string>, refused: int}
     */
    public function addMembers(DiscussionRoom $room, User $owner, array $userIds): array
    {
        $userIds = array_map('intval', $userIds);
        $allowed = array_values(array_intersect($userIds, $this->followNetworkIds($owner)));

        $room->members()->syncWithoutDetaching($allowed);
        $room->forgetMemberChecks();

        return [
            'added' => User::whereIn('id', $allowed)->orderBy('name')->pluck('name')->all(),
            'refused' => count($userIds) - count($allowed),
        ];
    }

    /** Save a message, move the room up in the activity order and tell listeners (S3-18). */
    public function postMessage(DiscussionRoom $room, User $user, string $body): DiscussionMessage
    {
        $message = DB::transaction(function () use ($room, $user, $body) {
            $room = DiscussionRoom::query()->lockForUpdate()->findOrFail($room->getKey());
            Gate::forUser($user)->authorize('post', $room);
            $message = new DiscussionMessage(['body' => $body]);
            $message->user()->associate($user);
            $room->messages()->save($message);

            $room->forceFill(['last_message_at' => $message->created_at])->save();

            return $message;
        }, 3);

        DiscussionMessagePosted::dispatch($message);

        return $message->setRelation('user', $user);
    }

    /**
     * Messages for the room page, oldest to newest: the latest page, or the page before $before.
     * Hidden messages are included; the view shows a placeholder to non-admins.
     *
     * @return array{0: Collection, 1: bool} the messages and whether older ones exist
     */
    public function pageOfMessages(DiscussionRoom $room, ?int $before = null): array
    {
        $messages = $room->messages()
            ->with('user:id,name,avatar_path')
            ->when($before, fn ($query) => $query->where('id', '<', $before))
            ->orderByDesc('id')
            ->limit(self::PAGE_SIZE + 1)
            ->get();

        $hasOlder = $messages->count() > self::PAGE_SIZE;

        return [$messages->take(self::PAGE_SIZE)->reverse()->values(), $hasOlder];
    }

    /** Visible messages newer than $afterId, for polling. Non-admins never receive hidden messages. */
    public function messagesAfter(DiscussionRoom $room, User $viewer, int $afterId): Collection
    {
        return $room->messages()
            ->where('id', '>', $afterId)
            ->when(! $viewer->isAdmin(), fn ($query) => $query->where('is_hidden', false))
            ->with('user:id,name,avatar_path')
            ->orderBy('id')
            ->limit(self::PAGE_SIZE)
            ->get();
    }

    /** The JSON shape sent to discussions.js. The body stays raw text; the script writes it with textContent. */
    public function toJson(DiscussionMessage $message, User $viewer): array
    {
        return [
            'id' => $message->id,
            'user' => [
                'id' => $message->user->id,
                'name' => $message->user->name,
                'avatarUrl' => $message->user->avatar_path ? asset('storage/'.$message->user->avatar_path) : null,
            ],
            'body' => $message->body,
            'isHidden' => (bool) $message->is_hidden,
            'createdAt' => $message->created_at->toIso8601String(),
            'isMine' => (int) $message->user_id === $viewer->id,
        ];
    }

    /** @return array<int, int> ids of people the user follows or who follow the user */
    private function followNetworkIds(User $user): array
    {
        return $user->following()->pluck('users.id')
            ->merge($user->followers()->pluck('users.id'))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn (int $id) => $id === $user->id)
            ->values()
            ->all();
    }
}
