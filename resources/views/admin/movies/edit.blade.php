@extends('layouts.admin')

@section('title', 'Edit movie')

@section('content')
    <a class="back-link" href="{{ route('admin.movies.index') }}">
        @include('partials.icon', ['name' => 'arrow-left']) Back to movies
    </a>

    <header class="page-header">
        <div>
            <h1>Edit {{ $movie->title }}</h1>
            <p class="page-subtitle">
                Used by {{ $movie->reviews_count }} review(s),
                {{ $movie->movie_list_items_count }} list entries,
                {{ $movie->watchlist_items_count }} watchlist items and
                {{ $movie->watch_history_count }} history entries.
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
            <label for="tmdb_id">TMDB id</label>
            <input id="tmdb_id" type="text" value="{{ $movie->tmdb_id }}" readonly>
            <p class="hint">The TMDB id links this movie to TMDB and cannot be changed.</p>
        </div>

        <div class="field">
            <label for="title">Title</label>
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
            <label for="overview">Overview</label>
            <textarea id="overview" name="overview" rows="6" maxlength="5000">{{ old('overview', $movie->overview) }}</textarea>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="release_date">Release date</label>
                <input
                    id="release_date"
                    type="date"
                    name="release_date"
                    value="{{ old('release_date', $movie->release_date?->format('Y-m-d')) }}"
                >
            </div>

            <div class="field">
                <label for="runtime">Runtime (minutes)</label>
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
            <label for="poster_path">Poster path</label>
            <input
                id="poster_path"
                type="text"
                name="poster_path"
                value="{{ old('poster_path', $movie->poster_path) }}"
                maxlength="255"
            >
        </div>

        <div class="field">
            <label for="trailer_url">Trailer URL</label>
            <input
                id="trailer_url"
                type="url"
                name="trailer_url"
                value="{{ old('trailer_url', $movie->trailer_url) }}"
                maxlength="255"
            >
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save changes</button>
            <a class="btn btn-ghost" href="{{ route('admin.movies.index') }}">Cancel</a>
        </div>
    </form>
@endsection
