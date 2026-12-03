<?php

namespace App\Services;

use App\Models\AiActionProposal;
use App\Models\User;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiLimitException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\Prompt;
use App\Services\Ai\Tools\ActionResult;
use App\Services\Ai\Tools\AddToWatchlistTool;
use App\Services\Ai\Tools\AssistantTool;
use App\Services\Ai\Tools\CreateMovieNightTool;
use App\Services\Ai\Tools\RateMovieTool;
use App\Services\Ai\Tools\ToolContext;
use App\Services\Ai\Tools\ToolRejectedException;
use Illuminate\Support\Str;

/**
 * «Ask MovieApp» that can act (final defense). The model only PROPOSES one of three actions;
 * it runs when the member who asked confirms it, once, before it expires.
 */
class AiActionAssistant
{
    /** @var array<string, AssistantTool> */
    private array $tools = [];

    public function __construct(
        private readonly AiGateway $ai,
        private readonly AiMovieAssistant $answers,
        AddToWatchlistTool $watchlist,
        RateMovieTool $rating,
        CreateMovieNightTool $movieNight,
    ) {
        foreach ([$watchlist, $rating, $movieNight] as $tool) {
            $this->tools[$tool->name()] = $tool;
        }
    }

    public function actionsLeftToday(User $user): int
    {
        return $this->ai->actionsLeftToday($user);
    }

    /**
     * The member's sentence → one pending proposal. Nothing of the member's data changes here.
     *
     * @param  string|null  $requestId  the S4-21 answer on the screen, so «the second one» has a meaning
     *
     * @throws ToolRejectedException|AiUnavailableException|AiLimitException
     */
    public function propose(User $user, string $message, ?string $requestId): AiActionProposal
    {
        $this->ai->ensureMemberCanAsk($user, 'assistant_act');

        $context = ToolContext::fromAnswer($requestId ? $this->answers->result($user, $requestId) : null);

        $call = $this->ai->tools(
            'assistant_act',
            $user,
            Prompt::render('act-request', ['now' => now()->format('l Y-m-d H:i')]),
            // The member's words and the movies on the screen, each fenced as data (FR-10).
            implode("\n\n", [
                Prompt::block('member_request', $message),
                Prompt::block('movies_on_screen', json_encode($context->numbered(), JSON_UNESCAPED_UNICODE)),
            ]),
            array_map(fn (AssistantTool $tool) => $tool->definition(), array_values($this->tools)),
        );

        if ($call === null) {
            throw new ToolRejectedException(__('I can add a movie to your watchlist, rate a movie or create a movie night. Try saying it another way.'));
        }

        $tool = $this->tools[$call->name];
        $prepared = $tool->prepare($user, $call->arguments, $context);

        return AiActionProposal::create([
            'user_id' => $user->id,
            'tool' => $tool->name(),
            'arguments' => $prepared->arguments,
            'summary' => $prepared->summary,
            'details' => $prepared->details,
            'status' => AiActionProposal::PENDING,
            'expires_at' => now()->addMinutes((int) config('ai.actions.expires_minutes')),
        ]);
    }

    /** A proposal its member may still answer, or null (someone else's, answered or expired). */
    public function open(User $user, string $id): ?AiActionProposal
    {
        $proposal = AiActionProposal::whereKey($id)->where('user_id', $user->id)->first();

        return $proposal?->isOpen() ? $proposal : null;
    }

    /**
     * The member pressed Confirm.
     *
     * @param  string|null  $place  typed on the card when a movie night had no place yet
     *
     * @throws ToolRejectedException|AiLimitException
     */
    public function confirm(User $user, string $id, ?string $place = null): ActionResult
    {
        // Looked up through the member: another member's proposal looks exactly like a missing one.
        $proposal = AiActionProposal::whereKey($id)->where('user_id', $user->id)->first();

        if ($proposal === null) {
            throw new ToolRejectedException(__('This suggestion was not found.'));
        }
        if ($proposal->status !== AiActionProposal::PENDING) {
            throw new ToolRejectedException(__('This suggestion was already answered.'));
        }
        if ($proposal->expires_at->isPast()) {
            $proposal->update(['status' => AiActionProposal::EXPIRED]);

            throw new ToolRejectedException(__('This suggestion has expired. Please ask again.'));
        }

        $type = 'action_'.$proposal->tool;
        $this->ai->ensureMemberCanAct($user, $type);

        // Only ONE request can move it out of «pending»: a double click or a replay updates 0 rows.
        $claimed = AiActionProposal::whereKey($proposal->id)
            ->where('status', AiActionProposal::PENDING)
            ->update(['status' => AiActionProposal::CONFIRMED, 'decided_at' => now()]);

        if ($claimed === 0) {
            throw new ToolRejectedException(__('This suggestion was already answered.'));
        }

        $arguments = $proposal->arguments;
        if ($proposal->tool === 'create_movie_night' && is_string($place) && trim($place) !== '') {
            $key = filter_var(trim($place), FILTER_VALIDATE_URL) ? 'meeting_url' : 'location';
            $arguments['night'][$key] = Str::limit(trim($place), 255, '');
        }

        try {
            $result = $this->tools[$proposal->tool]->execute($user, $arguments);
        } catch (ToolRejectedException $e) {
            $proposal->update(['status' => AiActionProposal::FAILED, 'result' => ['error' => $e->getMessage()]]);

            throw $e;
        }

        $proposal->update(['result' => ['message' => $result->message, 'url' => $result->url]]);
        $this->ai->recordAction($user, $type);

        return $result;
    }

    /** The member pressed Cancel. Only a pending proposal of their own can be cancelled. */
    public function cancel(User $user, string $id): bool
    {
        return AiActionProposal::whereKey($id)
            ->where('user_id', $user->id)
            ->where('status', AiActionProposal::PENDING)
            ->update(['status' => AiActionProposal::CANCELLED, 'decided_at' => now()]) === 1;
    }
}
