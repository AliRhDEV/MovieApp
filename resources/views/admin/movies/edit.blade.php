@extends('layouts.admin')

@section('title', __('Edit movie'))

@section('content')
    <a class="back-link" href="{{ route('admin.movies.index') }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to movies') }}
    </a>

    <header class="page-header">
        <div>
            <h1>{{ __('Edit :title', ['title' => $movie->title]) }}</h1>
            <p class="page-subtitle">
                {{ __('Used by :reviews review(s), :lists list entries, :watchlist watchlist items and :history history entries.', [
                    'reviews' => $movie->reviews_count,
                    'lists' => $movie->movie_list_items_count,
                    'watchlist' => $movie->watchlist_items_count,
                    'history' => $movie->watch_history_count,
                ]) }}
            </p>
        </div>
    </header>

    <form
        class="panel movie-form"
        style="max-width:760px;"
        method="POST"
        action="{{ route('admin.movies.update', ['movie' => $movie->id]) }}"
    >
        @csrf
        @method('PUT')

        <div class="field">
            <label for="tmdb_id">{{ __('TMDB id') }}</label>
            <input id="tmdb_id" type="text" value="{{ $movie->tmdb_id }}" readonly>
            <p class="hint">{{ __('The TMDB id links this movie to TMDB and cannot be changed.') }}</p>
        </div>

        <div class="field">
            <label for="title">{{ __('Title') }}</label>
            <input
                id="title"
                type="text"
                name="title"
                value="{{ old('title', $movie->title) }}"
                maxlength="255"
                required
            >
        </div>

        <div class="field">
            <label for="overview">{{ __('Overview') }}</label>
            <textarea id="overview" name="overview" rows="6" maxlength="5000">{{ old('overview', $movie->overview) }}</textarea>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="release_date">{{ __('Release date') }}</label>
                <input
                    id="release_date"
                    type="date"
                    name="release_date"
                    value="{{ old('release_date', $movie->release_date?->format('Y-m-d')) }}"
                >
            </div>

            <div class="field">
                <label for="runtime">{{ __('Runtime (minutes)') }}</label>
                <input
                    id="runtime"
                    type="number"
                    name="runtime"
                    value="{{ old('runtime', $movie->runtime) }}"
                    min="1"
                    max="1000"
                >
            </div>
        </div>

        <div class="field">
            <label for="poster_path">{{ __('Poster path') }}</label>
            <input
                id="poster_path"
                type="text"
                name="poster_path"
                value="{{ old('poster_path', $movie->poster_path) }}"
                maxlength="255"
            >
        </div>

        <div class="field">
            <label for="trailer_url">{{ __('Trailer URL') }}</label>
            <input
                id="trailer_url"
                type="url"
                name="trailer_url"
                value="{{ old('trailer_url', $movie->trailer_url) }}"
                maxlength="255"
            >
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">{{ __('Save changes') }}</button>
            <a class="btn btn-ghost" href="{{ route('admin.movies.index') }}">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
