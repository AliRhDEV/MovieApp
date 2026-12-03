<?php

namespace App\Services\Ai\Tools;

use App\Http\Requests\StoreMovieNightRequest;
use App\Models\User;
use App\Services\Ai\ToolDefinition;
use App\Services\MovieNightService;
use App\Services\MovieNightVotingService;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * «Create a movie night on Friday with Sara and Omar and nominate these» (final defense).
 * Same rules as the website: StoreMovieNightRequest, invitees among followers/following only,
 * MovieNightVotingService::propose() (at most two nominations per member).
 */
final class CreateMovieNightTool implements AssistantTool
{
    use ChecksLikeTheWebsite;

    /** MovieNightVotingService::propose(): «You can propose at most two movies.» */
    private const MAX_NOMINATIONS = 2;

    public function __construct(
        private readonly MovieResolver $movies,
        private readonly MovieNightService $nights,
        private readonly MovieNightVotingService $voting,
    ) {}

    public function name(): string
    {
        return 'create_movie_night';
    }

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            $this->name(),
            'Create ONE movie night hosted by the member, invite members by name and nominate movies for the vote.',
            [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string', 'description' => 'Short title. Empty if the member gave none.'],
                    'starts_at' => ['type' => 'string', 'description' => 'Date and time as YYYY-MM-DD HH:MM (24 h).'],
                    'location' => ['type' => 'string', 'description' => 'The place, only if the member said it.'],
                    'meeting_url' => ['type' => 'string', 'description' => 'An online meeting link, only if the member gave one.'],
                    'invitees' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Names of members to invite, exactly as written.'],
                    'nominate' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => MovieResolver::schema()], 'description' => 'Movies to nominate for the vote.'],
                ],
                'required' => ['starts_at'],
            ],
        );
    }

    public function prepare(User $user, array $arguments, ToolContext $context): PreparedAction
    {
        $night = $this->fields($arguments);
        $request = new StoreMovieNightRequest;

        // A missing place can still be typed on the confirmation card, so it is checked at confirm time.
        $needsPlace = $night['location'] === null && $night['meeting_url'] === null;
        $rules = $needsPlace ? Arr::except($request->rules(), ['location', 'meeting_url']) : $request->rules();
        $this->check($night, $rules, $request->messages());

        $guests = $this->guests($user, $arguments['invitees'] ?? []);
        $movies = $this->nominations($arguments['nominate'] ?? [], $context);

        return new PreparedAction(
            __('Create the movie night ":title" on :date?', [
                'title' => $night['title'],
                'date' => Carbon::parse($night['starts_at'])->translatedFormat('l j F, H:i'),
            ]),
            ['night' => $night, 'guests' => $guests, 'movies' => $movies],
            ['guests' => array_column($guests, 'name'), 'movies' => $movies, 'needs_place' => $needsPlace],
        );
    }

    public function execute(User $user, array $arguments): ActionResult
    {
        $request = new StoreMovieNightRequest;
        $night = $this->check(Arr::only($arguments['night'] ?? [], ['title', 'starts_at', 'location', 'meeting_url', 'description']), $request->rules(), $request->messages());

        // Still followers or following, and not blocked, at the moment of confirming.
        $guestIds = array_map('intval', array_column($arguments['guests'] ?? [], 'id'));
        if ($this->nights->eligibleMembersQuery($user)->whereIn('users.id', $guestIds)->count() !== count($guestIds)) {
            throw new ToolRejectedException(__('Someone on the guest list can no longer be invited. Please ask again.'));
        }

        $nominated = $arguments['movies'] ?? [];
        if (count($nominated) > self::MAX_NOMINATIONS) {
            throw new ToolRejectedException(__('You can propose at most two movies.'));
        }

        // TMDB is called before the transaction, so a slow TMDB never holds a database lock.
        $movies = array_map(fn (array $movie) => $this->movies->local((int) $movie['tmdb_id']), $nominated);

        try {
            // The night and its nominations together, or nothing at all.
            $created = DB::transaction(function () use ($user, $night, $movies) {
                $created = $this->nights->create($user, $night);

                foreach ($movies as $movie) {
                    $this->allow($user, 'propose', $created);
                    $this->voting->propose($created, $user, $movie);
                }

                return $created;
            });
        } catch (ValidationException $e) {
            throw new ToolRejectedException((string) collect($e->errors())->flatten()->first());
        }

        if ($guestIds !== []) {
            $this->allow($user, 'invite', $created);
            $this->nights->invite($created, $user, $guestIds); // sends the usual invitation notifications
        }

        return new ActionResult(
            __('Movie night ":title" created.', ['title' => $created->title]),
            route('movie-nights.show', $created),
        );
    }

    private function fields(array $arguments): array
    {
        return [
            'title' => $this->text($arguments['title'] ?? null, 120) ?? __('Movie night'),
            'starts_at' => $this->date($arguments['starts_at'] ?? null),
            'location' => $this->text($arguments['location'] ?? null, 255),
            'meeting_url' => $this->text($arguments['meeting_url'] ?? null, 255),
            'description' => null,
        ];
    }

    private function text(mixed $value, int $max): ?string
    {
        return is_string($value) && trim($value) !== '' ? Str::limit(trim($value), $max, '') : null;
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value, config('app.timezone'))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return null; // «required» then refuses it with the website's message
        }
    }

    /** @return list<array{id: int, name: string}> each name matched to exactly one eligible member */
    private function guests(User $host, mixed $names): array
    {
        $names = collect(is_array($names) ? $names : [])
            ->filter(fn ($name) => is_string($name) && trim($name) !== '')
            ->map(fn (string $name) => Str::limit(trim($name), 60, ''))
            ->unique()
            ->values();

        $max = (int) config('ai.actions.max_invitees');
        if ($names->count() > $max) {
            throw new ToolRejectedException(__('You can invite at most :count members this way.', ['count' => $max]));
        }

        $guests = [];
        foreach ($names as $name) {
            // Only people the host follows or who follow the host, and not blocked: the website's rule.
            $matches = $this->nights->eligibleMembersQuery($host)
                ->where('users.name', 'like', '%'.addcslashes($name, '%_\\').'%')
                ->orderBy('users.name')
                ->limit(5)
                ->get(['users.id', 'users.name']);

            $exact = $matches->filter(fn (User $member) => mb_strtolower($member->name) === mb_strtolower($name));
            $match = $matches->count() === 1 ? $matches->first() : ($exact->count() === 1 ? $exact->first() : null);

            if ($matches->isEmpty()) {
                throw new ToolRejectedException(__('":name" is not among the members you follow or who follow you.', ['name' => $name]));
            }
            if ($match === null) {
                throw new ToolRejectedException(__('More than one member matches ":name". Please write the full name.', ['name' => $name]));
            }

            $guests[$match->id] = ['id' => (int) $match->id, 'name' => $match->name];
        }

        return array_values($guests);
    }

    private function nominations(mixed $references, ToolContext $context): array
    {
        $references = array_values(array_filter(is_array($references) ? $references : [], 'is_array'));

        if (count($references) > self::MAX_NOMINATIONS) {
            throw new ToolRejectedException(__('You can propose at most two movies.'));
        }

        return collect($references)
            ->map(fn (array $reference) => $this->movies->resolve($reference, $context))
            ->unique('tmdb_id')
            ->values()
            ->all();
    }
}
