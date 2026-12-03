<?php

namespace App\Http\Controllers;

use App\Services\Ai\AiInvalidOutputException;
use App\Services\Ai\AiLimitException;
use App\Services\Ai\AiUnavailableException;
use App\Services\AiActionAssistant;
use App\Services\AiMovieAssistant;
use App\Services\AssistantAnswerExpiredException;
use App\Services\AssistantSearchException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * «Ask MovieApp» (S4-21). Asking stores the answer and redirects to it, so the page can be
 * reloaded and the add-to-watchlist buttons come back to the same answer.
 */
class AssistantController extends Controller
{
    public function index(Request $request, AiMovieAssistant $assistant, AiActionAssistant $actions): View
    {
        $user = $request->user();
        $requestId = $request->query('request');
        $result = is_string($requestId) ? $assistant->result($user, $requestId) : null;

        return view('assistant.index', [
            'enabled' => $assistant->isEnabled(),
            'questionsLeft' => $assistant->questionsLeftToday($user),
            'result' => $result,
            'requestId' => $result ? $requestId : null,
            'expired' => is_string($requestId) && $result === null,
            'watchlistTmdbIds' => $result
                ? $user->watchlistItems()->join('movies', 'movies.id', '=', 'watchlist_items.movie_id')->pluck('movies.tmdb_id')->map(fn ($id) => (int) $id)->all()
                : [],
            // Final defense: the open proposal to confirm, and the actions left today.
            'proposal' => is_string($request->query('proposal')) ? $actions->open($user, $request->query('proposal')) : null,
            'actionsLeft' => $actions->actionsLeftToday($user),

        ]);
    }

    public function ask(Request $request, AiMovieAssistant $assistant): RedirectResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        return $this->run(fn () => redirect()->route('assistant.index', [
            'request' => $assistant->ask($request->user(), trim($validated['prompt'])),
        ]));
    }

    public function more(Request $request, AiMovieAssistant $assistant): RedirectResponse
    {
        $validated = $request->validate([
            'request_id' => ['required', 'uuid'],
        ]);

        return $this->run(function () use ($assistant, $request, $validated) {
            if (! $assistant->more($request->user(), $validated['request_id'])) {
                return redirect()->route('assistant.index', ['request' => $validated['request_id']])
                    ->with('assistant_status', __('No more suggestions for this question. Try asking in other words.'));
            }

            return redirect()->route('assistant.index', ['request' => $validated['request_id']]);
        });
    }

    /** The same friendly messages for every way the assistant can fail (FR-2, FR-8, FR-9). */
    private function run(callable $action): RedirectResponse
    {
        $back = fn (string $key, string $message) => redirect()->route('assistant.index')->withInput()->with($key, $message);

        try {
            return $action();
        } catch (AiUnavailableException) {
            return $back('assistant_resting', __('The assistant is resting. Try «For you» instead.'));
        } catch (AiLimitException) {
            return $back('assistant_error', __('Daily limit reached. The assistant will be back tomorrow.'));
        } catch (AiInvalidOutputException) {
            return $back('assistant_error', __('Sorry, the assistant could not understand that. Try saying it another way.'));
        } catch (AssistantSearchException) {
            return $back('assistant_error', __('Movies are temporarily unavailable. Please try again later.'));
        } catch (AssistantAnswerExpiredException) {
            return $back('assistant_error', __('This answer has expired. Please ask again.'));
        }
    }
}
