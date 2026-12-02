<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Actor connections (S4-24): how two people are linked through the movies they acted in together.
 *
 * The graph has two kinds of nodes: people ("p:287") and movies ("m:550"). A person is linked to the movies
 * they acted in, a movie to its cast, so a chain always alternates person, movie, person, ...
 * "Degrees" is the number of movies in the chain.
 *
 * search() is a plain bidirectional breadth-first search that only talks to a callback, so the unit tests run
 * it on a fake graph. connect() and explore() plug TMDB into it (cached, ten requests at a time).
 */
class ActorGraphService
{
    /** BR-2: the most movies a chain may have, and the most TMDB calls one search may spend. */
    public const MAX_DEGREES = 6;

    public const MAX_CALLS = 600;

    /** FR-2: a person's movies must have this many votes, and only the 40 most popular are followed. */
    public const MIN_VOTES = 100;

    public const MOVIES_PER_PERSON = 40;

    /** FR-2: only the 15 top-billed actors of a movie are followed. */
    public const CAST_PER_MOVIE = 15;

    /** FR-4: co-stars shown per click in the explore graph. */
    public const COSTARS = 15;

    /** FR-5 */
    private const PATH_CACHE_DAYS = 7;

    /** A search that found nothing is remembered for a short time, so repeating it does not spend 600 calls again. */
    private const NOT_FOUND_MINUTES = 60;

    private const EXPLORE_CACHE_HOURS = 24;

    private const IMAGE_BASE = 'https://image.tmdb.org/t/p/w185';

    public function __construct(private readonly MovieApiService $movieApi) {}

    // ---- The search itself (no TMDB, no cache) ----

    /**
     * Bidirectional breadth-first search from $from to $to.
     *
     * $expand receives a list of node keys and returns, for each of them, the keys of its neighbours:
     * callable(array<int, string>): array<string, array<int, string>>. Every node it is asked about costs one call.
     * The search stops after $maxDegrees movies (two steps each) or when $maxCalls calls are used up.
     *
     * @return array{found: bool, nodes: array<int, string>, calls: int}
     */
    public static function search(string $from, string $to, callable $expand, int $maxDegrees = self::MAX_DEGREES, int $maxCalls = self::MAX_CALLS): array
    {
        if ($from === $to) {
            return ['found' => true, 'nodes' => [$from], 'calls' => 0];
        }

        $maxSteps = $maxDegrees * 2;
        // seen[side][node] = the node it was reached from (null for the start). f = from the first person, b = from the second.
        $seen = ['f' => [$from => null], 'b' => [$to => null]];
        $frontier = ['f' => [$from], 'b' => [$to]];
        $depth = ['f' => 0, 'b' => 0];
        $calls = 0;

        while ($frontier['f'] !== [] && $frontier['b'] !== [] && $maxSteps > $depth['f'] + $depth['b']) {
            $room = $maxCalls - $calls;

            if ($room <= 0) {
                break;
            }

            // Always grow the smaller side: far fewer nodes to look up.
            $side = count($frontier['f']) <= count($frontier['b']) ? 'f' : 'b';
            $other = $side === 'f' ? 'b' : 'f';

            $nodes = $frontier[$side];
            $partial = count($nodes) > $room;

            if ($partial) {
                $nodes = array_slice($nodes, 0, $room);
            }

            $neighbours = $expand($nodes);
            $calls += count($nodes);
            $next = [];

            foreach ($nodes as $node) {
                foreach ($neighbours[$node] ?? [] as $neighbour) {
                    if (array_key_exists($neighbour, $seen[$side])) {
                        continue;
                    }

                    $seen[$side][$neighbour] = $node;

                    if (array_key_exists($neighbour, $seen[$other])) {
                        return ['found' => true, 'nodes' => self::join($seen, $neighbour), 'calls' => $calls];
                    }

                    $next[] = $neighbour;
                }
            }

            if ($partial) {
                break; // The budget ended in the middle of a layer.
            }

            $frontier[$side] = $next;
            $depth[$side]++;
        }

        return ['found' => false, 'nodes' => [], 'calls' => $calls];
    }

    /** The whole chain, from the first person to the second, through the node where the two searches met. */
    private static function join(array $seen, string $meeting): array
    {
        $first = [];

        for ($node = $meeting; $node !== null; $node = $seen['f'][$node]) {
            $first[] = $node;
        }

        $second = [];

        for ($node = $seen['b'][$meeting]; $node !== null; $node = $seen['b'][$node]) {
            $second[] = $node;
        }

        return [...array_reverse($first), ...$second];
    }

    // ---- With TMDB ----

    /**
     * The chain of movies linking two people, or found = false. Found chains are cached for 7 days under a key that
     * does not depend on the order of the two ids, so the second question costs no TMDB call (FR-5).
     * Throws when TMDB cannot be reached at all.
     *
     * @return array{found: bool, degrees: int, path: array<int, array>}
     */
    public function connect(int $from, int $to): array
    {
        $low = min($from, $to);
        $high = max($from, $to);
        $foundKey = "connections:path:{$low}:{$high}";
        $noneKey = "connections:none:{$low}:{$high}";

        if (Cache::has($noneKey)) {
            return ['found' => false, 'degrees' => 0, 'path' => []];
        }

        $nodes = Cache::get($foundKey);

        if (! is_array($nodes)) {
            // The search always runs on English data, so one cached search serves every language.
            $english = $this->movieApi->inLocale('en');
            $result = self::search("p:{$low}", "p:{$high}", fn (array $nodes) => $this->expand($english, $nodes));

            if (! $result['found']) {
                Cache::put($noneKey, true, now()->addMinutes(self::NOT_FOUND_MINUTES));

                return ['found' => false, 'degrees' => 0, 'path' => []];
            }

            $nodes = $result['nodes'];
            Cache::put($foundKey, $nodes, now()->addDays(self::PATH_CACHE_DAYS));
        }

        // The chain is stored from the lower id to the higher one; hand it back in the order that was asked for.
        if ($from > $to) {
            $nodes = array_reverse($nodes);
        }

        return [
            'found' => true,
            'degrees' => count(array_filter($nodes, fn (string $node) => str_starts_with($node, 'm:'))),
            'path' => $this->describe($nodes),
        ];
    }

    /**
     * One person's top co-stars, with the movies they share (FR-4).
     *
     * @return array{center: array, nodes: array<int, array>}
     */
    public function explore(int $personId): array
    {
        return Cache::remember(
            'connections:explore:'.app()->getLocale().':'.$personId,
            now()->addHours(self::EXPLORE_CACHE_HOURS),
            fn () => $this->buildExplore($personId),
        );
    }

    private function buildExplore(int $personId): array
    {
        $person = $this->movieApi->getPerson($personId);
        $movies = $this->topMovies($this->movieApi->personMovieCredits($personId)['cast'] ?? []);

        $requests = [];

        foreach ($movies as $movie) {
            $requests['m:'.$movie['id']] = ['path' => 'movie/'.$movie['id'].'/credits'];
        }

        $credits = $this->movieApi->cachedPool($requests);

        if ($requests !== [] && count(array_filter($credits)) === 0) {
            throw new RuntimeException('TMDB did not answer.');
        }

        $costars = [];

        foreach ($movies as $movie) {
            foreach ($this->topCast($credits['m:'.$movie['id']] ?? []) as $actor) {
                if ((int) $actor['id'] === $personId) {
                    continue;
                }

                $costars[$actor['id']] ??= ['person' => $actor, 'movies' => []];
                $costars[$actor['id']]['movies'][] = $movie;
            }
        }

        uasort($costars, fn (array $a, array $b) => [count($b['movies']), (float) ($b['person']['popularity'] ?? 0)]
            <=> [count($a['movies']), (float) ($a['person']['popularity'] ?? 0)]);

        $nodes = [];

        foreach (array_slice($costars, 0, self::COSTARS, true) as $costar) {
            $nodes[] = $this->personItem($costar['person']['id'], $costar['person']['name'], $costar['person']['profile_path'] ?? null) + [
                'count' => count($costar['movies']),
                'shared' => array_map(
                    fn (array $movie) => $this->movieItem($movie['id'], $movie['title'], $movie['poster_path'] ?? null),
                    array_slice($costar['movies'], 0, 8),
                ),
            ];
        }

        return [
            'center' => $this->personItem($personId, (string) ($person['name'] ?? ''), $person['profile_path'] ?? null),
            'nodes' => $nodes,
        ];
    }

    /**
     * Neighbours of every node, looked up in TMDB (cached, ten at a time). A person leads to their 40 most
     * popular movies with 100+ votes, a movie to its 15 top-billed actors; adult titles never appear (BR-3).
     *
     * @param  array<int, string>  $nodes
     * @return array<string, array<int, string>>
     */
    private function expand(MovieApiService $api, array $nodes): array
    {
        $requests = [];

        foreach ($nodes as $node) {
            $requests[$node] = str_starts_with($node, 'p:')
                ? ['path' => 'person/'.substr($node, 2).'/movie_credits']
                : ['path' => 'movie/'.substr($node, 2).'/credits'];
        }

        $responses = $api->cachedPool($requests);

        // One broken request is skipped; no answer at all means TMDB is down and "not connected" would be a lie.
        if ($requests !== [] && count(array_filter($responses)) === 0) {
            throw new RuntimeException('TMDB did not answer.');
        }

        $neighbours = [];

        foreach ($nodes as $node) {
            $data = $responses[$node] ?? [];

            $neighbours[$node] = str_starts_with($node, 'p:')
                ? array_map(fn (array $movie) => 'm:'.$movie['id'], $this->topMovies($data['cast'] ?? []))
                : array_map(fn (array $actor) => 'p:'.$actor['id'], $this->topCast($data));
        }

        return $neighbours;
    }

    /** @return array<int, array> the person's films worth following, most popular first */
    private function topMovies(array $cast): array
    {
        $movies = array_filter($cast, fn ($movie) => is_array($movie)
            && isset($movie['id'], $movie['title'])
            && empty($movie['adult'])
            && (int) ($movie['vote_count'] ?? 0) >= self::MIN_VOTES);

        usort($movies, fn (array $a, array $b) => (float) ($b['popularity'] ?? 0) <=> (float) ($a['popularity'] ?? 0));

        return array_slice(array_values($movies), 0, self::MOVIES_PER_PERSON);
    }

    /** @return array<int, array> the movie's top-billed actors, in billing order */
    private function topCast(array $credits): array
    {
        $cast = array_filter($credits['cast'] ?? [], fn ($actor) => is_array($actor)
            && isset($actor['id'], $actor['name'])
            && empty($actor['adult']));

        usort($cast, fn (array $a, array $b) => (int) ($a['order'] ?? 999) <=> (int) ($b['order'] ?? 999));

        return array_slice(array_values($cast), 0, self::CAST_PER_MOVIE);
    }

    // ---- Showing a chain ----

    /**
     * Names, photos and links for every node of a chain, in the member's language. Looked up once through the
     * cache; if TMDB fails for one of them the node still shows with its number.
     *
     * @param  array<int, string>  $nodes
     * @return array<int, array>
     */
    private function describe(array $nodes): array
    {
        $requests = [];

        foreach ($nodes as $node) {
            $requests[$node] = ['path' => (str_starts_with($node, 'p:') ? 'person/' : 'movie/').substr($node, 2)];
        }

        $details = $this->movieApi->cachedPool($requests);

        return array_map(function (string $node) use ($details) {
            $id = (int) substr($node, 2);
            $data = $details[$node] ?? [];

            return str_starts_with($node, 'p:')
                ? $this->personItem($id, (string) ($data['name'] ?? '#'.$id), $data['profile_path'] ?? null)
                : $this->movieItem($id, (string) ($data['title'] ?? '#'.$id), $data['poster_path'] ?? null);
        }, $nodes);
    }

    /** One person as the graph shows them: name, photo and link. Throws a 404 RequestException for an unknown id. */
    public function person(int $id): array
    {
        $person = $this->movieApi->getPerson($id);

        return $this->personItem($id, (string) ($person['name'] ?? '#'.$id), $person['profile_path'] ?? null);
    }

    private function personItem(int $id, string $name, ?string $image): array
    {
        return [
            'type' => 'person',
            'id' => $id,
            'title' => $name,
            'image' => $image ? self::IMAGE_BASE.$image : null,
            'url' => route('people.show', ['id' => $id], false),
        ];
    }

    private function movieItem(int $id, string $title, ?string $image): array
    {
        return [
            'type' => 'movie',
            'id' => $id,
            'title' => $title,
            'image' => $image ? self::IMAGE_BASE.$image : null,
            'url' => route('movies.show', ['id' => $id], false),
        ];
    }
}
