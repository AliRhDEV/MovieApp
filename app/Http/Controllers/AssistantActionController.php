<?php

namespace App\Http\Controllers;

use App\Services\Ai\AiLimitException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\Tools\ToolRejectedException;
use App\Services\AiActionAssistant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Final defense: «Ask MovieApp» proposes an action, the member confirms or cancels it. */
class AssistantActionController extends Controller
{
    /** POST /assistant/act: the member's sentence becomes a pending proposal shown on the page. */
    public function act(Request $request, AiActionAssistant $actions): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'min:3', 'max:300'],
            'request_id' => ['nullable', 'uuid'],
        ]);
        $answer = $validated['request_id'] ?? null;

        $back = fn (string $key, string $message) => redirect()
            ->route('assistant.index', array_filter(['request' => $answer]))
            ->withInput()
            ->with($key, $message);

        try {
            $proposal = $actions->propose($request->user(), trim($validated['action']), $answer);
        } catch (ToolRejectedException $e) {
            return $back('assistant_error', $e->getMessage());
        } catch (AiUnavailableException) {
            return $back('assistant_resting', __('The assistant is resting. Try «For you» instead.'));
        } catch (AiLimitException) {
            return $back('assistant_error', __('Daily limit reached. The assistant will be back tomorrow.'));
        }

        return redirect()->route('assistant.index', array_filter(['request' => $answer, 'proposal' => $proposal->id]));
    }

    /** POST /assistant/actions/{proposal}/confirm */
    public function confirm(Request $request, string $proposal, AiActionAssistant $actions): RedirectResponse
    {
        $validated = $request->validate(['place' => ['nullable', 'string', 'max:255']]);

        try {
            $result = $actions->confirm($request->user(), $proposal, $validated['place'] ?? null);
        } catch (ToolRejectedException $e) {
            return redirect()->route('assistant.index')->with('assistant_error', $e->getMessage());
        } catch (AiLimitException) {
            return redirect()->route('assistant.index')
                ->with('assistant_error', __("You have reached today's limit of actions. You can do more tomorrow."));
        }

        return redirect()->route('assistant.index')
            ->with('assistant_done', $result->message)
            ->with('assistant_done_url', $result->url);
    }

    /** POST /assistant/actions/{proposal}/cancel */
    public function cancel(Request $request, string $proposal, AiActionAssistant $actions): RedirectResponse
    {
        $actions->cancel($request->user(), $proposal);

        return redirect()->route('assistant.index')->with('assistant_status', __('Cancelled. Nothing was changed.'));
    }
}
