@extends('layouts.admin')

@section('title', __('Manage movies'))

@section('content')
    <header class="page-header">
        <div>
            <h1>{{ __('Manage movies') }}</h1>
            <p class="page-subtitle">
                {{ __('These are the movies saved in this application\'s own database. They are created automatically the first time a member reviews a movie or adds it to a list.') }}
            </p>
        </div>
    </header>

    <form
        class="toolbar admin-toolbar movie-search"
        method="GET"
        action="{{ route('admin.movies.index') }}"
    >
        <label for="movie-search">{{ __('Search by title or TMDB id') }}</label>

        <input
            id="movie-search"
            type="search"
            name="q"
            value="{{ $search }}"
            maxlength="255"
        >

        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>

        @if ($search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.movies.index') }}">{{ __('Clear search') }}</a>
        @endif
    </form>

    <p class="muted text-sm admin-count">{{ __(':count matching movie(s).', ['count' => $movies->total()]) }}</p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Movie') }}</th>
                    <th scope="col">{{ __('TMDB id') }}</th>
                    <th scope="col">{{ __('Release') }}</th>
                    <th scope="col">{{ __('Used by') }}</th>
                    <th scope="col">{{ __('Actions') }}</th>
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
                        <td class="muted cell-num">{{ $movie->tmdb_id }}</td>
                        <td class="muted cell-nowrap">{{ $movie->release_date?->translatedFormat('M j, Y') ?? __('Unknown') }}</td>
                        <td class="usage">
                            {{ trans_choice(':count review|:count reviews', $movie->reviews_count) }}<br>
                            {{ trans_choice(':count list entry|:count list entries', $movie->movie_list_items_count) }}<br>
                            {{ __(':count on watchlists', ['count' => $movie->watchlist_items_count]) }}<br>
                            {{ __(':count in history', ['count' => $movie->watch_history_count]) }}
                        </td>
                        <td>
                            <div class="cell-actions">
                                <a
                                    class="btn btn-secondary btn-sm"
                                    href="{{ route('admin.movies.edit', ['movie' => $movie->id]) }}"
                                >
                                    @include('partials.icon', ['name' => 'edit'])
                                    {{ __('Edit') }}
                                </a>

                                <details class="delete-confirmation">
                                    <summary>{{ __('Delete movie') }}</summary>

                                    <p>
                                        {{ __('Permanently delete this movie and its :reviews review(s), :lists list entries, :watchlist watchlist items and :history history entries? This cannot be undone.', [
                                            'reviews' => $movie->reviews_count,
                                            'lists' => $movie->movie_list_items_count,
                                            'watchlist' => $movie->watchlist_items_count,
                                            'history' => $movie->watch_history_count,
                                        ]) }}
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
                                            {{ __('I confirm deletion of :name.', ['name' => $movie->title]) }}
                                        </label>

                                        <button
                                            class="btn btn-danger btn-sm"
                                            type="submit"
                                        >
                                            {{ __('Permanently delete movie') }}
                                        </button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="5">
                            <x-empty-state icon="search" :title="__('No movies found.')"
                                :action="['label' => __('Clear filters'), 'url' => route('admin.movies.index')]" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $movies])
@endsection
