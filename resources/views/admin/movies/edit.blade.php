@extends('layouts.admin')

@section('title', 'Edit movie')

@push('styles')
    <style>
        .movie-form {
            max-width: 700px;
            padding: 20px;
            background: #1f2937;
            border-radius: 10px;
        }

        .movie-form label {
            display: block;
            margin: 16px 0 6px;
        }

        .movie-form input,
        .movie-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #6b7280;
            border-radius: 6px;
            background: #111827;
            color: #f9fafb;
            font: inherit;
        }

        .movie-form input[readonly] {
            color: #9ca3af;
        }

        .movie-form .hint {
            margin: 4px 0 0;
            color: #9ca3af;
            font-size: 13px;
        }

        .movie-form a {
            color: #fca5a5;
        }

        .admin-button {
            margin-top: 20px;
            margin-right: 12px;
            padding: 10px 18px;
            border: 0;
            border-radius: 6px;
            background: #dc2626;
            color: white;
            font: inherit;
            cursor: pointer;
        }
    </style>
@endpush

@section('content')
    <p><a href="{{ route('admin.movies.index') }}" style="color:#fca5a5;">&larr; Back to movies</a></p>

    <h1>Edit {{ $movie->title }}</h1>

    <p>
        Used by {{ $movie->reviews_count }} review(s),
        {{ $movie->movie_list_items_count }} list entries,
        {{ $movie->watchlist_items_count }} watchlist items and
        {{ $movie->watch_history_count }} history entries.
    </p>

    <form
        class="movie-form"
        method="POST"
        action="{{ route('admin.movies.update', ['movie' => $movie->id]) }}"
    >
        @csrf
        @method('PUT')

        <label for="tmdb_id">TMDB id</label>
        <input id="tmdb_id" type="text" value="{{ $movie->tmdb_id }}" readonly>
        <p class="hint">The TMDB id links this movie to TMDB and cannot be changed.</p>

        <label for="title">Title</label>
        <input
            id="title"
            type="text"
            name="title"
            value="{{ old('title', $movie->title) }}"
            maxlength="255"
            required
        >

        <label for="overview">Overview</label>
        <textarea id="overview" name="overview" rows="6" maxlength="5000">{{ old('overview', $movie->overview) }}</textarea>

        <label for="release_date">Release date</label>
        <input
            id="release_date"
            type="date"
            name="release_date"
            value="{{ old('release_date', $movie->release_date?->format('Y-m-d')) }}"
        >

        <label for="runtime">Runtime (minutes)</label>
        <input
            id="runtime"
            type="number"
            name="runtime"
            value="{{ old('runtime', $movie->runtime) }}"
            min="1"
            max="1000"
        >

        <label for="poster_path">Poster path</label>
        <input
            id="poster_path"
            type="text"
            name="poster_path"
            value="{{ old('poster_path', $movie->poster_path) }}"
            maxlength="255"
        >

        <label for="trailer_url">Trailer URL</label>
        <input
            id="trailer_url"
            type="url"
            name="trailer_url"
            value="{{ old('trailer_url', $movie->trailer_url) }}"
            maxlength="255"
        >

        <button class="admin-button" type="submit">Save changes</button>
        <a href="{{ route('admin.movies.index') }}">Cancel</a>
    </form>
@endsection