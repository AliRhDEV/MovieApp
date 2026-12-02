<?php

namespace App\Http\Controllers;

use App\Services\GlobalSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Search box in the top bar (suggestions) and the full results page (S4-16). */
class SearchController extends Controller
{
    private const MIN = 2;

    private const MAX = 60;

    /** GET /search/suggest?q= : up to 3 of each type as JSON (FR-1). */
    public function suggest(Request $request, GlobalSearchService $search): JsonResponse
    {
        $request->merge(['q' => trim((string) $request->query('q', ''))]);

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:'.self::MIN, 'max:'.self::MAX],
            // The actor connections pickers (S4-24) ask for a few more people than the top bar does.
            'limit' => ['nullable', 'integer', 'min:1', 'max:8'],
        ]);

        return response()->json($search->suggest($request->user(), $validated['q'], (int) ($validated['limit'] ?? 3)));
    }

    /** GET /search?q=&type=&page= : full results, one tab per type (FR-3). */
    public function index(Request $request, GlobalSearchService $search): View
    {
        $request->merge(['q' => trim((string) $request->query('q', ''))]);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:'.self::MAX],
            'type' => ['nullable', Rule::in(['all', ...GlobalSearchService::TYPES])],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $query = (string) ($validated['q'] ?? '');
        $type = (string) ($validated['type'] ?? 'all');
        $page = (int) ($validated['page'] ?? 1);

        $groups = [];
        $paginator = null;
        $unavailable = false;
        $tooShort = $query !== '' && mb_strlen($query) < self::MIN;

        if ($query !== '' && ! $tooShort) {
            if ($type === 'all') {
                // A short overview of every type; "See all" opens the tab.
                $groups = $search->suggest($request->user(), $query, 5);
                $unavailable = $groups['unavailable'];
                unset($groups['unavailable']);
            } else {
                try {
                    $paginator = $search->page($request->user(), $type, $query, $page);
                } catch (ConnectionException|RequestException|RuntimeException $e) {
                    report($e);
                    $unavailable = true;
                }
            }
        }

        return view('search.index', [
            'query' => $query,
            'type' => $type,
            'groups' => $groups,
            'paginator' => $paginator,
            'unavailable' => $unavailable,
            'tooShort' => $tooShort,
            'types' => GlobalSearchService::TYPES,
            'hasResults' => $type === 'all'
                ? collect($groups)->flatten(1)->isNotEmpty()
                : ($paginator?->isNotEmpty() ?? false),
        ]);
    }
}
