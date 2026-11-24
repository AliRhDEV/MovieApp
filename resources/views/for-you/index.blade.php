@extends('layouts.app')

@section('title', 'For you')

@section('content')
    <div class="results-header">
        <h1>For you</h1>
        <span class="muted">
            Based on your favourite genres, people and reviews
            &middot; <a href="{{ route('preferences.edit') }}">Edit preferences</a>
        </span>
    </div>

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            @foreach($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif

    @if($hint)
        <div class="alert alert-info" role="status">
            {{ $hint }} &middot; <a href="{{ route('preferences.edit') }}">Go to preferences</a>
        </div>
    @endif

    @if($unavailable)
        <p class="alert alert-error" role="alert">Suggestions are temporarily unavailable.</p>
    @elseif(count($movies) === 0)
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'star'])</span>
            <p>No suggestions yet. Favourite some genres and people, or write a review, to get started.</p>
        </div>
    @else
        <div class="movie-grid">
            @foreach($movies as $movie)
                @include('movies.partials.movie-card', ['movie' => $movie, 'subtitle' => $movie['reason'] ?? null])
            @endforeach
        </div>

        @if($totalPages > 1)
            <nav class="pager" aria-label="Pages">
                @if($page > 1)
                    <a href="{{ route('for-you.index', ['page' => $page - 1]) }}" rel="prev">&larr; Previous</a>
                @else
                    <span class="disabled">&larr; Previous</span>
                @endif

                <span class="page-status">Page {{ $page }} of {{ $totalPages }}</span>

                @if($page < $totalPages)
                    <a href="{{ route('for-you.index', ['page' => $page + 1]) }}" rel="next">Next &rarr;</a>
                @else
                    <span class="disabled">Next &rarr;</span>
                @endif
            </nav>
        @endif
    @endif
@endsection
