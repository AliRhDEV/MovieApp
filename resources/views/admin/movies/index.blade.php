@extends('layouts.admin')

@section('title', 'Manage movies')

@push('styles')
    <style>
        .movie-search {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .movie-search input {
            padding: 10px;
            border: 1px solid #6b7280;
            border-radius: 6px;
            font: inherit;
        }

        .movies-table-wrapper {
            overflow-x: auto;
        }

        .movies-table {
            width: 100%;
            border-collapse: collapse;
        }

        .movies-table th,
        .movies-table td {
            padding: 14px;
            border-bottom: 1px solid #374151;
            text-align: left;
            vertical-align: top;
        }

        .movies-table th {
            background: #1f2937;
        }

        .movies-table a,
        .movie-search a {
            color: #fca5a5;
        }

        .usage {
            color: #9ca3af;
            font-size: 14px;
            line-height: 1.6;
        }

        .admin-button {
            display: inline-block;
            padding: 9px 12px;
            border: 0;
            border-radius: 6px;
            background: #374151;
            color: white;
            font: inherit;
            cursor: pointer;
            text-decoration: none;
        }

        .movies-table a.admin-button {
            color: white;
        }

        .admin-button-danger {
            background: #b91c1c;
        }

        .delete-confirmation {
            margin-top: 10px;
        }

        .delete-confirmation summary {
            color: #fca5a5;
            cursor: pointer;
        }

        .delete-confirmation label {
            display: block;
            margin: 12px 0;
            line-height: 1.5;
        }
    </style>
@endpush

@section('content')
    <h1>Manage movies</h1>

    <p>
        These are the movies saved in this application's own database. They are
        created automatically the first time a member reviews a movie or adds it
        to a list.
    </p>

    <form
        class="movie-search"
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

        <button class="admin-button" type="submit">Search</button>

        @if ($search !== '')
            <a href="{{ route('admin.movies.index') }}">Clear search</a>
        @endif
    </form>

    <p>{{ $movies->total() }} matching movie(s).</p>

    <div class="movies-table-wrapper">
        <table class="movies-table">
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
                        <td>{{ $movie->tmdb_id }}</td>
                        <td>{{ $movie->release_date?->format('M j, Y') ?? 'Unknown' }}</td>
                        <td class="usage">
                            {{ $movie->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $movie->reviews_count) }}<br>
                            {{ $movie->movie_list_items_count }} list {{ \Illuminate\Support\Str::plural('entry', $movie->movie_list_items_count) }}<br>
                            {{ $movie->watchlist_items_count }} on watchlists<br>
                            {{ $movie->watch_history_count }} in history
                        </td>
                        <td>
                            <a
                                class="admin-button"
                                href="{{ route('admin.movies.edit', ['movie' => $movie->id]) }}"
                            >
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
                                        class="admin-button admin-button-danger"
                                        type="submit"
                                    >
                                        Permanently delete movie
                                    </button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No movies found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $movies])
@endsection