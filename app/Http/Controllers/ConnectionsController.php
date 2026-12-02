<?php

namespace App\Http\Controllers;

use App\Services\ActorGraphService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Actor connections: how two people are linked through movies, and one person's network of co-stars (S4-24). */
class ConnectionsController extends Controller
{
    /** GET /connections?from=&to= : the page; a shared link carries both ids and the script runs the query (FR-1, FR-6). */
    public function index(Request $request, ActorGraphService $graph): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'integer', 'min:1', 'max:99999999'],
            'to' => ['nullable', 'integer', 'min:1', 'max:99999999'],
        ]);

        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;

        return view('connections.index', [
            'from' => $from,
            'to' => $to,
            // Names for the two boxes. Cached with the person pages; if TMDB fails the page still opens and the script fills them in.
            'fromPerson' => $this->personOrNull($graph, $from),
            'toPerson' => $this->personOrNull($graph, $to),
        ]);
    }

    /** GET /connections/path?from=&to= : the shortest chain of movies between two people as JSON (FR-2). */
    public function path(Request $request, ActorGraphService $graph): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'integer', 'min:1', 'max:99999999'],
            'to' => ['required', 'integer', 'min:1', 'max:99999999', 'different:from'],
        ], [
            'to.different' => __('Pick two different people.'),
        ]);

        $from = (int) $validated['from'];
        $to = (int) $validated['to'];

        try {
            $people = ['from' => $graph->person($from), 'to' => $graph->person($to)];
            $result = $graph->connect($from, $to);
        } catch (RequestException $e) {
            report($e);

            return $this->failure($e);
        } catch (ConnectionException|RuntimeException $e) {
            report($e);

            return $this->unavailable();
        }

        return response()->json($result + $people + [
            'message' => $result['found'] ? null : __('No connection found within :count steps.', ['count' => ActorGraphService::MAX_DEGREES]),
        ]);
    }

    /** GET /connections/explore/{tmdbId} : the top co-stars of one person and the movies they share (FR-4). */
    public function explore(int $tmdbId, ActorGraphService $graph): JsonResponse
    {
        try {
            return response()->json($graph->explore($tmdbId));
        } catch (RequestException $e) {
            report($e);

            return $this->failure($e);
        } catch (ConnectionException|RuntimeException $e) {
            report($e);

            return $this->unavailable();
        }
    }

    private function personOrNull(ActorGraphService $graph, ?int $id): ?array
    {
        if ($id === null) {
            return null;
        }

        try {
            return $graph->person($id);
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            return null;
        }
    }

    private function failure(RequestException $e): JsonResponse
    {
        if ($e->response->status() === 404) {
            return response()->json(['message' => __('This person could not be found.')], 404);
        }

        return $this->unavailable();
    }

    private function unavailable(): JsonResponse
    {
        return response()->json(['message' => __('Movie data is temporarily unavailable. Please try again later.')], 503);
    }
}
