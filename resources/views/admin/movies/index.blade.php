@extends('layouts.admin')

@section('title', 'Manage movies')

@section('content')
    <header class="page-header">
        <div>
            <h1>Manage movies</h1>
            <p class="page-subtitle">
                These are the movies saved in this application's own database. They are
                created automatically the first time a member reviews a movie or adds it
                to a list.
            </p>
        </div>
    </header>

    <form
        class="toolbar movie-search"
        method="GET"
        action="{{ route('admin.movies.index') }}"
    >
        <label for="movie-search">Search by title or TMDB id</label>

        <input
            id="movie-search"
            type="search"
            name="q"
            value="{{ $search }}"
            maxlength="255"
        >

        <button class="btn btn-primary" type="submit">Search</button>

        @if ($search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.movies.index') }}">Clear search</a>
        @endif
    </form>

    <p class="muted text-sm">{{ $movies->total() }} matching movie(s).</p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Movie</th>
                    <th scope="col">TMDB id</th>
                    <th scope="col">Release</th>
                    <th scope="col">Used by</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movies as $movie)
                    <tr>
                        <td>
                            <a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">
                                {{ $movie->title }}
                            </a>
                        </td>
                        <td class="muted">{{ $movie->tmdb_id }}</td>
                        <td class="muted" style="white-space:nowrap;">{{ $movie->release_date?->format('M j, Y') ?? 'Unknown' }}</td>
                        <td class="usage">
                            {{ $movie->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $movie->reviews_count) }}<br>
                            {{ $movie->movie_list_items_count }} list {{ \Illuminate\Support\Str::plural('entry', $movie->movie_list_items_count) }}<br>
                            {{ $movie->watchlist_items_count }} on watchlists<br>
                            {{ $movie->watch_history_count }} in history
                        </td>
                        <td>
                            <div class="cell-actions">
                                <a
                                    class="btn btn-secondary btn-sm"
                                    href="{{ route('admin.movies.edit', ['movie' => $movie->id]) }}"
                                >
                                    @include('partials.icon', ['name' => 'edit'])
                                    Edit
                                </a>

                                <details class="delete-confirmation">
                                    <summary>Delete movie</summary>

                                    <p>
                                        Permanently delete this movie and its
                                        {{ $movie->reviews_count }} review(s),
                                        {{ $movie->movie_list_items_count }} list entries,
                                        {{ $movie->watchlist_items_count }} watchlist items and
                                        {{ $movie->watch_history_count }} history entries?
                                        This cannot be undone.
                                    </p>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.movies.destroy', ['movie' => $movie->id]) }}"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <label>
                                            <input
                                                type="checkbox"
                                                name="confirm_delete"
                                                value="1"
                                                required
                                            >
                                            I confirm deletion of {{ $movie->title }}.
                                        </label>

                                        <button
                                            class="btn btn-danger btn-sm"
                                            type="submit"
                                        >
                                            Permanently delete movie
                                        </button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="5">No movies found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $movies])
@endsection
