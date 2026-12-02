<?php

namespace App\Services;

use App\Models\DiscussionRoom;
use App\Models\MovieList;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as PaginatorContract;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Pagination\LengthAwarePaginator;
use RuntimeException;

/**
 * One search over movies and people (TMDB) and members, public lists and discussion rooms (our database) (S4-16).
 * One method per type; each returns items shaped as [title, subtitle, url, image] so the dropdown and the
 * results page can show them the same way. Privacy rules of S2-23, S3-11 and S3-12 are unchanged (BR-1).
 */
class GlobalSearchService
{
    public const TYPES = ['movies', 'people', 'members', 'lists', 'rooms'];

    public const PER_PAGE = 20;

    /** TMDB never returns more than 500 pages. */
    private const MAX_TMDB_PAGE = 500;

    private const IMAGE_BASE = 'https://image.tmdb.org/t/p/w92';

    public function __construct(
        private readonly MovieApiService $movieApi,
        private readonly DiscussionService $discussions,
    ) {}

    /**
     * The dropdown: up to $limit of every type. A TMDB failure leaves movies and people empty and
     * sets 'unavailable' while the local groups still work (FR-6).
     *
     * @return array{movies: array, people: array, members: array, lists: array, rooms: array, unavailable: bool}
     */
    public function suggest(User $viewer, string $query, int $limit = 3): array
    {
        $unavailable = false;

        return [
            'movies' => $this->tmdbGuarded($unavailable, fn () => $this->movies($query, 1)->take($limit)),
            'people' => $this->tmdbGuarded($unavailable, fn () => $this->people($query, 1)->take($limit)),
            'members' => $this->membersQuery($query)->limit($limit)->get()->map($this->member(...))->all(),
            'lists' => $this->listsQuery($query)->limit($limit)->get()->map($this->list(...))->all(),
            'rooms' => $this->roomsQuery($viewer, $query)->limit($limit)->get()->map($this->room(...))->all(),
            'unavailable' => $unavailable,
        ];
    }

    /** One page (20 items) of one type for /search?type=…. */
    public function page(User $viewer, string $type, string $query, int $page): PaginatorContract
    {
        $page = max(1, $page);

        return match ($type) {
            'movies' => $this->tmdbPage($this->movieApi->searchMovies($query, min($page, self::MAX_TMDB_PAGE)), $page, $this->movieItem(...)),
            'people' => $this->tmdbPage($this->movieApi->searchPeople($query, min($page, self::MAX_TMDB_PAGE)), $page, $this->personItem(...)),
            'members' => $this->membersQuery($query)->paginate(self::PER_PAGE, ['*'], 'page', $page)->through($this->member(...)),
            'lists' => $this->listsQuery($query)->paginate(self::PER_PAGE, ['*'], 'page', $page)->through($this->list(...)),
            'rooms' => $this->roomsQuery($viewer, $query)->paginate(self::PER_PAGE, ['*'], 'page', $page)->through($this->room(...)),
        };
    }

    /** Whether the type comes from TMDB (and can therefore be unavailable). */
    public function isTmdbType(string $type): bool
    {
        return in_array($type, ['movies', 'people'], true);
    }

    // ---- TMDB types ----

    private function movies(string $query, int $page)
    {
        $data = $this->movieApi->searchMovies($query, $page);

        return collect($data['results'] ?? [])->filter(fn ($movie) => is_array($movie) && isset($movie['id'], $movie['title']))
            ->map($this->movieItem(...))->values();
    }

    private function people(string $query, int $page)
    {
        $data = $this->movieApi->searchPeople($query, $page);

        return collect($data['results'] ?? [])->filter(fn ($person) => is_array($person) && isset($person['id'], $person['name']))
            ->map($this->personItem(...))->values();
    }

    /** @param callable(array): array $map */
    private function tmdbPage(array $data, int $page, callable $map): LengthAwarePaginator
    {
        $items = collect($data['results'] ?? [])->filter(fn ($row) => is_array($row))->map($map)->values();
        $total = min((int) ($data['total_results'] ?? $items->count()), self::MAX_TMDB_PAGE * self::PER_PAGE);

        return new LengthAwarePaginator($items, $total, self::PER_PAGE, $page, [
            'path' => request()->url(),
            'query' => request()->except('page'),
        ]);
    }

    private function movieItem(array $movie): array
    {
        $year = isset($movie['release_date']) && is_string($movie['release_date']) ? substr($movie['release_date'], 0, 4) : '';

        return [
            'title' => (string) $movie['title'],
            'subtitle' => $year !== '' ? $year : null,
            'url' => route('movies.show', ['id' => $movie['id']], false),
            'image' => ! empty($movie['poster_path']) ? self::IMAGE_BASE.$movie['poster_path'] : null,
        ];
    }

    private function personItem(array $person): array
    {
        return [
            'title' => (string) $person['name'],
            'subtitle' => ! empty($person['known_for_department']) ? (string) $person['known_for_department'] : null,
            'url' => route('people.show', ['id' => $person['id']], false),
            'image' => ! empty($person['profile_path']) ? self::IMAGE_BASE.$person['profile_path'] : null,
        ];
    }

    /** Runs a TMDB call; on failure returns [] and flags the outage (FR-6). */
    private function tmdbGuarded(bool &$unavailable, callable $call): array
    {
        try {
            return $call()->all();
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);
            $unavailable = true;

            return [];
        }
    }

    // ---- Local types ----

    /** Blocked members never appear (FR-4). */
    private function membersQuery(string $query)
    {
        return User::query()
            ->where('is_blocked', false)
            ->whereRaw(...$this->like('users.name', $query))
            ->orderBy('name')->orderBy('id')
            ->select(['id', 'name', 'avatar_path', 'is_profile_public']);
    }

    /** Public lists only, of members who are not blocked: the same rule as the "Public lists" page. */
    private function listsQuery(string $query)
    {
        return MovieList::query()->public()
            ->whereHas('user', fn ($users) => $users->where('is_blocked', false))
            ->whereRaw(...$this->like('movie_lists.title', $query))
            ->with('user:id,name')
            ->withCount('movies')
            ->latest()->latest('id');
    }

    /** Public rooms and the viewer's own rooms (admins see all, as everywhere else). */
    private function roomsQuery(User $viewer, string $query)
    {
        return $this->discussions->visibleRooms($viewer)
            ->whereRaw(...$this->like('discussion_rooms.name', $query))
            ->with('movie:id,title,poster_path')
            ->orderByRaw(DiscussionService::ACTIVITY_ORDER)
            ->orderByDesc('discussion_rooms.id');
    }

    private function member(User $user): array
    {
        // A private profile shows the name only: no avatar, no description (FR-4).
        $isOpen = (bool) $user->is_profile_public;

        return [
            'title' => $user->name,
            'subtitle' => null,
            'url' => route('users.show', ['user' => $user->id], false),
            'image' => $isOpen && $user->avatar_path ? asset('storage/'.$user->avatar_path) : null,
        ];
    }

    private function list(MovieList $list): array
    {
        return [
            'title' => $list->title,
            'subtitle' => __('By :name', ['name' => $list->user?->name ?? '']).' · '
                .trans_choice(':count movie|:count movies', (int) $list->movies_count),
            'url' => route('lists.show', ['list' => $list->id], false),
            'image' => null,
        ];
    }

    private function room(DiscussionRoom $room): array
    {
        return [
            'title' => $room->name,
            'subtitle' => $room->movie?->title ?? __('Discussion room'),
            'url' => route('discussions.show', ['room' => $room->id], false),
            'image' => $room->movie?->poster_path ? self::IMAGE_BASE.$room->movie->poster_path : null,
        ];
    }

    /**
     * Case-insensitive "contains" with % and _ in the text treated literally (BR-2).
     * "!" is the escape character, so no backslash handling differs between SQLite and PostgreSQL.
     *
     * @return array{0: string, 1: array{0: string}}
     */
    private function like(string $column, string $query): array
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($query));

        return ['LOWER('.$column.") LIKE ? ESCAPE '!'", ['%'.$escaped.'%']];
    }
}
