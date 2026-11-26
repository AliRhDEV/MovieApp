<?php

namespace App\Http\Controllers;

use App\Models\MovieList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MovieListController extends Controller
{
    /** The signed-in user's own lists. */
    public function index(Request $request): View
    {
        $lists = $request->user()
            ->movieLists()
            ->withCount('movies')
            ->latest()
            ->paginate(12);

        return view('lists.index', compact('lists'));
    }

    /** Every member's public lists (S2-22). */
    public function publicIndex(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($validated['search'] ?? ''));

        $lists = MovieList::public()
            // Hide lists of blocked accounts, like the rest of the site does.
            ->whereHas('user', fn ($query) => $query->where('is_blocked', false))
            ->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.$search.'%'))
            ->with('user:id,name')
            ->withCount('movies')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('lists.public', compact('lists', 'search'));
    }

    public function create(): View
    {
        return view('lists.create', ['list' => new MovieList(['is_public' => false])]);
    }

    public function store(Request $request): RedirectResponse
    {
        // user_id comes from the signed-in user, never from the form.
        $list = $request->user()->movieLists()->create($this->validated($request));

        return redirect()
            ->route('lists.show', $list)
            ->with('status', __('List ":title" created.', ['title' => $list->title]));
    }

    public function show(MovieList $list): View
    {
        // 403 if the list is private and not yours.
        Gate::authorize('view', $list);

        $list->load('user');
        $movies = $list->movies()->orderByPivot('created_at', 'desc')->paginate(20);

        return view('lists.show', compact('list', 'movies'));
    }

    public function edit(MovieList $list): View
    {
        Gate::authorize('update', $list);

        return view('lists.edit', compact('list'));
    }

    public function update(Request $request, MovieList $list): RedirectResponse
    {
        Gate::authorize('update', $list);

        $list->update($this->validated($request));

        return redirect()
            ->route('lists.show', $list)
            ->with('status', __('List updated.'));
    }

    public function destroy(MovieList $list): RedirectResponse
    {
        Gate::authorize('delete', $list);

        $title = $list->title;
        // The movies in the list are removed too (cascade on movie_list_items).
        $list->delete();

        return redirect()
            ->route('lists.index')
            ->with('status', __('List ":title" deleted.', ['title' => $title]));
    }

    /** Same rules for create and edit. */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        return [
            'title' => trim($data['title']),
            'description' => isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null,
            // An unticked checkbox is not sent at all, so default to private.
            'is_public' => $request->boolean('is_public'),
        ];
    }
}
