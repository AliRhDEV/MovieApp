<?php

namespace App\Services\Ai\Tools;

use App\Http\Requests\StoreWatchlistItemRequest;
use App\Models\User;
use App\Services\Ai\ToolDefinition;
use Illuminate\Database\UniqueConstraintViolationException;

/** «Add the second one to my watchlist» (final defense). Same rules as WatchlistController::store(). */
final class AddToWatchlistTool implements AssistantTool
{
    use ChecksLikeTheWebsite;

    public function __construct(private readonly MovieResolver $movies) {}

    public function name(): string
    {
        return 'add_to_watchlist';
    }

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            $this->name(),
            'Add ONE movie to the member\'s own watchlist. Use "pick" for a movie on the member\'s screen, otherwise "title".',
            ['type' => 'object', 'properties' => MovieResolver::schema()],
        );
    }

    public function prepare(User $user, array $arguments, ToolContext $context): PreparedAction
    {
        $movie = $this->movies->resolve($arguments, $context);
        $this->check(['tmdb_id' => $movie['tmdb_id']], (new StoreWatchlistItemRequest)->rules());

        $onWatchlist = $user->watchlistItems()
            ->whereHas('movie', fn ($query) => $query->where('tmdb_id', $movie['tmdb_id']))
            ->exists();

        if ($onWatchlist) {
            throw new ToolRejectedException(__('":title" is already in your watchlist.', ['title' => $movie['title']]));
        }

        return new PreparedAction(
            __('Add ":title" to your watchlist?', ['title' => MovieResolver::label($movie)]),
            ['movie' => $movie],
            ['movies' => [$movie]],
        );
    }

    public function execute(User $user, array $arguments): ActionResult
    {
        $tmdbId = (int) ($arguments['movie']['tmdb_id'] ?? 0);
        $this->check(['tmdb_id' => $tmdbId], (new StoreWatchlistItemRequest)->rules());
        $movie = $this->movies->local($tmdbId);

        $alreadyThere = new ToolRejectedException(__('":title" is already in your watchlist.', ['title' => $movie->title]));

        // Created through the member, so user_id never comes from the model.
        if ($user->watchlistItems()->where('movie_id', $movie->id)->exists()) {
            throw $alreadyThere;
        }

        try {
            $user->watchlistItems()->create(['movie_id' => $movie->id]);
        } catch (UniqueConstraintViolationException) {
            throw $alreadyThere; // two confirms at the same moment: the unique key stopped the duplicate
        }

        return new ActionResult(__('Added ":title" to your watchlist.', ['title' => $movie->title]), route('watchlist.index'));
    }
}
