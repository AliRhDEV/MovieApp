<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDiscussionMessageRequest;
use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Services\DiscussionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Messages inside a room: polling, posting and deleting (S3-11). */
class DiscussionMessageController extends Controller
{
    public function __construct(private DiscussionService $discussions) {}

    /** JSON for discussions.js: visible messages newer than ?after=, at most 50. */
    public function index(Request $request, DiscussionRoom $room): JsonResponse
    {
        Gate::authorize('view', $room);

        $validated = $request->validate(['after' => ['nullable', 'integer', 'min:0']]);
        $user = $request->user();

        $messages = $this->discussions
            ->messagesAfter($room, $user, (int) ($validated['after'] ?? 0))
            ->map(fn (DiscussionMessage $message) => $this->discussions->toJson($message, $user))
            ->values();

        return response()->json(['messages' => $messages]);
    }

    /** Post a message. Answers 201 JSON to discussions.js and a redirect to a normal form post. */
    public function store(StoreDiscussionMessageRequest $request, DiscussionRoom $room): JsonResponse|RedirectResponse
    {
        Gate::authorize('post', $room);

        $message = $this->discussions->postMessage($room, $request->user(), $request->validated('body'));

        if ($request->expectsJson()) {
            return response()->json(['message' => $this->discussions->toJson($message, $request->user())], 201);
        }

        return redirect()->to(route('discussions.show', $room).'#message-'.$message->id);
    }

    /** Authors delete their own message for good. scopeBindings() gives 404 for a message of another room. */
    public function destroy(Request $request, DiscussionRoom $room, DiscussionMessage $message): RedirectResponse|Response
    {
        Gate::authorize('deleteMessage', [$room, $message]);

        $message->delete();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('discussions.show', $room)
            ->with('status', 'Your message was deleted.');
    }
}
