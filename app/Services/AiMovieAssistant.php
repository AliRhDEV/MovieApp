<?php

namespace App\Services;

use App\Models\User;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiInvalidOutputException;
use App\Services\Ai\AiLimitException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\Prompt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * «Ask MovieApp» (S4-21 FR-1 to FR-5) in three steps:
 *   1. parse   the model turns the member's sentence into TMDB filters (JSON);
 *   2. search  the app asks TMDB, merges and ranks real movies, drops what the member saw;
 *   3. explain the model picks the best 6 of those 12 and says why.
 * The model never chooses a movie TMDB did not return (BR-1): every id is checked.
 */
class AiMovieAssistant
{
    private const LANGUAGES = ['en' => 'English', 'ar' => 'Arabic', 'fr' => 'French'];

    public function __construct(
        private readonly AiGateway $ai,
        private readonly MovieApiService $movies,
    ) {}

    public function isEnabled(): bool
    {
        return $this->ai->isEnabled();
    }

    public function questionsLeftToday(User $user): int
    {
        return $this->ai->questionsLeftToday($user);
    }

    /**
     * @return string the id of the stored answer, shown by result()
     *
     * @throws AiUnavailableException|AiLimitException|AiInvalidOutputException
     * @throws AssistantSearchException when TMDB cannot be reached
     */
    public function ask(User $user, string $prompt): string
    {
        $this->ai->ensureMemberCanAsk($user, 'assistant_parse');

        $filters = $this->parse($user, $prompt);
        $candidates = ($filters['off_topic'] ?? false) ? [] : $this->search($user, $filters);
        $picks = $candidates === [] ? [] : $this->explain($user, 'assistant_explain', $prompt, $candidates, []);

        $requestId = (string) Str::uuid();
        $this->store($requestId, [
            'user_id' => $user->id,
            'prompt' => $prompt,
            'filters' => $filters,
            'candidates' => $candidates,
            'picks' => $picks,
            'shown' => array_column($picks, 'tmdb_id'),
        ]);

        return $requestId;
    }

    /**
     * «Show me something else» (FR-5): explain again with the movies not shown yet.
     *
     * @return bool false when every candidate was already shown
     */
    public function more(User $user, string $requestId): bool
    {
        $answer = $this->find($user, $requestId);
        $remaining = array_diff_key($answer['candidates'], array_flip($answer['shown']));

        if ($remaining === []) {
            return false;
        }

        $this->ai->ensureMemberCanAsk($user, 'assistant_more');
        $picks = $this->explain($user, 'assistant_more', $answer['prompt'], $remaining, $answer['shown']);

        $answer['picks'] = $picks;
        $answer['shown'] = array_values(array_unique([...$answer['shown'], ...array_column($picks, 'tmdb_id')]));
        $this->store($requestId, $answer);

        return true;
    }

    /**
     * A stored answer, for its owner only (BR-1). Each pick is the TMDB movie plus «reason».
     *
     * @return array{prompt: string, filters: array, picks: list<array>, more_available: bool}|null
     */
    public function result(User $user, string $requestId): ?array
    {
        try {
            $answer = $this->find($user, $requestId);
        } catch (AssistantAnswerExpiredException) {
            return null;
        }

        return [
            'prompt' => $answer['prompt'],
            'filters' => $answer['filters'],
            'picks' => array_values(array_filter(array_map(
                fn (array $pick) => isset($answer['candidates'][$pick['tmdb_id']])
                    ? $answer['candidates'][$pick['tmdb_id']] + ['reason' => $pick['reason']]
                    : null,
                $answer['picks']
            ))),
            'more_available' => count(array_diff(array_keys($answer['candidates']), $answer['shown'])) > 0,
        ];
    }

    /** Step 1 (FR-2): the member's words become filters. */
    private function parse(User $user, string $prompt): array
    {
        $genres = config('movies.genres');

        return $this->ai->json(
            'assistant_parse',
            $user,
            Prompt::render('parse-request', ['genres' => implode(', ', $genres)]),
            Prompt::block('member_request', $prompt),
            fn (array $data) => self::validFilters($data, $genres),
        );
    }

    /**
     * The model's filters, cleaned: only known genres, sane years and runtime, short strings.
     * Null when the answer does not even have the shape we asked for.
     *
     * @param  array<int, string>  $genres  TMDB id => name
     */
    public static function validFilters(array $data, array $genres): ?array
    {
        if (! array_key_exists('genres', $data) || ! is_array($data['genres'])) {
            return null;
        }

        $byName = collect($genres)->mapWithKeys(fn (string $name, int $id) => [mb_strtolower($name) => $id]);
        $genreIds = collect($data['genres'])
            ->filter(fn ($name) => is_string($name))
            ->map(fn (string $name) => $byName->get(mb_strtolower(trim($name))))
            ->filter()->unique()->take(3)->values()->all();

        $year = fn ($value) => is_numeric($value) && (int) $value >= 1900 && (int) $value <= (int) now()->year + 2 ? (int) $value : null;
        [$from, $to] = [$year($data['year_from'] ?? null), $year($data['year_to'] ?? null)];
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $runtime = $data['max_runtime'] ?? null;
        $strings = fn ($list, int $max, int $length) => collect(is_array($list) ? $list : [])
            ->filter(fn ($item) => is_string($item) && trim($item) !== '')
            ->map(fn (string $item) => Str::limit(trim($item), $length, ''))
            ->unique()->take($max)->values()->all();

        return [
            'genre_ids' => $genreIds,
            'year_from' => $from,
            'year_to' => $to,
            'max_runtime' => is_numeric($runtime) && (int) $runtime >= 30 && (int) $runtime <= 400 ? (int) $runtime : null,
            'keywords' => $strings($data['keywords'] ?? [], 5, 40),
            'similar_to' => $strings($data['similar_to'] ?? [], 3, 100),
            'mood' => is_string($data['mood'] ?? null) ? Str::limit(trim($data['mood']), 80, '') : '',
            'off_topic' => ($data['off_topic'] ?? false) === true,
        ];
    }

    /**
     * Step 2 (FR-3): discover with the filters, plus TMDB's recommendations for each «like X»
     * title; drop what the member watched or reviewed; keep the 12 best by rating × popularity.
     *
     * @return array<int, array> TMDB movies keyed by id
     */
    private function search(User $user, array $filters): array
    {
        $discover = ['include_adult' => 'false', 'sort_by' => 'popularity.desc', 'vote_count.gte' => 50];
        if ($filters['genre_ids'] !== []) {
            $discover['with_genres'] = implode(',', $filters['genre_ids']);
        }
        if ($filters['year_from'] !== null) {
            $discover['primary_release_date.gte'] = $filters['year_from'].'-01-01';
        }
        if ($filters['year_to'] !== null) {
            $discover['primary_release_date.lte'] = $filters['year_to'].'-12-31';
        }
        if ($filters['max_runtime'] !== null) {
            $discover['with_runtime.lte'] = $filters['max_runtime'];
            $discover['with_runtime.gte'] = 40; // no shorts with an unknown runtime
        }

        $requests = ['discover' => ['path' => 'discover/movie', 'parameters' => $discover]];
        foreach ($filters['similar_to'] as $index => $title) {
            $requests['search'.$index] = ['path' => 'search/movie', 'parameters' => ['query' => $title, 'include_adult' => 'false']];
        }

        try {
            $first = $this->movies->poolGet($requests);

            // The «like X» movies themselves, then their recommendations in a second burst.
            $sourceIds = collect($first)
                ->filter(fn ($result, $key) => str_starts_with((string) $key, 'search'))
                ->map(fn ($result) => $result['results'][0]['id'] ?? null)
                ->filter()->unique()->values();

            $second = $this->movies->poolGet($sourceIds->mapWithKeys(fn (int $id) => [
                'recommendations'.$id => ['path' => 'movie/'.$id.'/recommendations'],
            ])->all());
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            throw new AssistantSearchException('TMDB is not available.', 0, $e);
        }

        $found = collect($first['discover']['results'] ?? []);
        foreach ($second as $result) {
            $found = $found->concat($this->keepMatching($result['results'] ?? [], $filters));
        }

        $seen = $this->seenTmdbIds($user)->merge($sourceIds)->flip();

        return $found
            ->filter(fn ($movie) => is_array($movie) && isset($movie['id'], $movie['title']) && ! $seen->has($movie['id']))
            ->unique('id')
            ->sortByDesc(fn (array $movie) => (float) ($movie['vote_average'] ?? 0) * log10((float) ($movie['popularity'] ?? 0) + 10))
            ->take((int) config('ai.assistant.candidates'))
            ->keyBy('id')
            ->all();
    }

    /** Recommendations ignore the filters, so the genre and year filters are applied here. */
    private function keepMatching(array $movies, array $filters): array
    {
        return array_values(array_filter($movies, function ($movie) use ($filters) {
            if (! is_array($movie)) {
                return false;
            }
            if ($filters['genre_ids'] !== [] && array_intersect($filters['genre_ids'], $movie['genre_ids'] ?? []) === []) {
                return false;
            }
            $year = (int) substr((string) ($movie['release_date'] ?? ''), 0, 4);

            return ($filters['year_from'] === null || $year >= $filters['year_from'])
                && ($filters['year_to'] === null || ($year > 0 && $year <= $filters['year_to']));
        }));
    }

    /** TMDB ids of the movies the member already watched or reviewed (FR-3). */
    private function seenTmdbIds(User $user)
    {
        return DB::table('movies')
            ->whereIn('id', $user->watchHistory()->select('movie_id'))
            ->orWhereIn('id', $user->reviews()->select('movie_id'))
            ->pluck('tmdb_id')
            ->map(fn ($id) => (int) $id);
    }

    /**
     * Step 3 (FR-4): the model picks from the real candidates only. Ids it invents, or that
     * were already shown, are dropped; an answer with no usable pick counts as invalid.
     *
     * @param  array<int, array>  $candidates
     * @param  list<int>  $exclude
     * @return list<array{tmdb_id: int, reason: string}>
     */
    private function explain(User $user, string $type, string $prompt, array $candidates, array $exclude): array
    {
        $genres = config('movies.genres');
        $list = collect($candidates)->map(fn (array $movie) => [
            'tmdb_id' => (int) $movie['id'],
            'title' => $movie['title'],
            'year' => substr((string) ($movie['release_date'] ?? ''), 0, 4) ?: null,
            'genres' => collect($movie['genre_ids'] ?? [])->map(fn ($id) => $genres[$id] ?? null)->filter()->values()->all(),
            'overview' => Str::limit((string) ($movie['overview'] ?? ''), 300),
        ])->values()->all();

        $count = (int) config('ai.assistant.picks');
        $allowed = array_diff(array_keys($candidates), $exclude);

        return $this->ai->json(
            $type,
            $user,
            Prompt::render('explain-picks', [
                'count' => (string) $count,
                'language' => self::LANGUAGES[app()->getLocale()] ?? 'English',
            ]),
            implode("\n\n", [
                Prompt::block('member_request', $prompt),
                Prompt::block('member_taste', json_encode($this->taste($user), JSON_UNESCAPED_UNICODE)),
                Prompt::block('candidates', json_encode($list, JSON_UNESCAPED_UNICODE)),
            ]),
            fn (array $data) => self::validPicks($data, $allowed, $count),
        );
    }

    /**
     * @param  list<int>  $allowedIds
     * @return list<array{tmdb_id: int, reason: string}>|null
     */
    public static function validPicks(array $data, array $allowedIds, int $max): ?array
    {
        $allowed = array_flip($allowedIds);
        $picks = collect(is_array($data['picks'] ?? null) ? $data['picks'] : [])
            ->filter(fn ($pick) => is_array($pick) && is_numeric($pick['tmdb_id'] ?? null) && isset($allowed[(int) $pick['tmdb_id']])
                && is_string($pick['reason'] ?? null) && trim($pick['reason']) !== '')
            ->map(fn (array $pick) => ['tmdb_id' => (int) $pick['tmdb_id'], 'reason' => Str::limit(trim($pick['reason']), 220)])
            ->unique('tmdb_id')
            ->take($max)
            ->values()
            ->all();

        return $picks === [] ? null : $picks;
    }

    /** What the model may know about the member: genre names and movie titles only, never names or e-mails (BR-2). */
    private function taste(User $user): array
    {
        $loved = $user->reviews()->with('movie:id,title')->orderByDesc('rating')->latest()->limit(3)->get();

        return [
            'favourite_genres' => $user->favoriteGenres()->pluck('name')->take(3)->values()->all(),
            'loved_movies' => $loved->map(fn ($review) => $review->movie?->title.' ('.$review->rating.'/5)')->filter()->values()->all(),
        ];
    }

    private function store(string $requestId, array $answer): void
    {
        Cache::put('assistant:'.$requestId, $answer, now()->addMinutes((int) config('ai.assistant.cache_minutes')));
    }

    private function find(User $user, string $requestId): array
    {
        $answer = Cache::get('assistant:'.$requestId);

        if (! is_array($answer) || ($answer['user_id'] ?? null) !== $user->id) {
            throw new AssistantAnswerExpiredException('Unknown or expired answer.');
        }

        return $answer;
    }
}
