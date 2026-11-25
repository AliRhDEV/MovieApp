@extends('layouts.app')

@section('title', 'Upcoming Movies')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'calendar']) Coming soon</span>
            <h1>Upcoming Movies</h1>
            <p class="page-subtitle">The most anticipated movies coming soon.</p>
        </div>
    </header>

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <div>
                @foreach($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        </div>
    @endif

    @if($error)
        <p class="alert alert-error">{{ $error }}</p>
    @elseif(count($movies) === 0)
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'calendar'])</span>
            <p>No upcoming movies found. Please check back later.</p>
        </div>
    @else
        <div class="movie-grid">
            @foreach($movies as $movie)
                @php
                    $releaseDate = \Illuminate\Support\Carbon::parse($movie['release_date']);
                    $daysLeft = (int) now()->startOfDay()->diffInDays($releaseDate->copy()->startOfDay());
                    $detailsUrl = route('movies.show', ['id' => $movie['id']]);
                @endphp
                <article class="movie-card">
                    <a class="poster-wrap" href="{{ $detailsUrl }}" tabindex="-1" aria-hidden="true">
                        @if(!empty($movie['poster_path']))
                            <img loading="lazy"
                                 src="https://image.tmdb.org/t/p/w342{{ $movie['poster_path'] }}"
                                 alt="Poster for {{ $movie['title'] ?? 'movie' }}">
                        @else
                            <div class="poster-fallback">
                                @include('partials.icon', ['name' => 'image'])
                                No poster available
                            </div>
                        @endif
                        <span class="overlay">
                            <span class="overlay-text">{{ \Illuminate\Support\Str::limit(($movie['overview'] ?? '') ?: 'No overview available.', 140) }}</span>
                        </span>
                    </a>
                    <div class="card-body">
                        <h3><a href="{{ $detailsUrl }}">{{ $movie['title'] ?? 'Untitled' }}</a></h3>
                        <p class="card-meta">
                            <span class="release-badge">{{ $releaseDate->format('M j, Y') }}</span>
                            <span>in {{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }}</span>
                            {{-- S3-19 FR-8: a calendar icon per card, same export as the movie page. --}}
                            <a class="btn btn-ghost btn-sm" href="{{ route('movies.calendar.ics', $movie['id']) }}"
                               aria-label="Add {{ $movie['title'] ?? 'this movie' }} release to calendar" title="Add to calendar">
                                @include('partials.icon', ['name' => 'calendar'])
                            </a>
                        </p>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if(!$error && $totalPages > 1)
        <nav class="pager" aria-label="Pages">
            @if($page > 1)
                <a href="{{ route('movies.upcoming', ['page' => $page - 1]) }}" rel="prev">&larr; Previous</a>
            @else
                <span class="disabled">&larr; Previous</span>
            @endif

            <span class="page-status">Page {{ $page }} of {{ $totalPages }}</span>

            @if($page < $totalPages)
                <a href="{{ route('movies.upcoming', ['page' => $page + 1]) }}" rel="next">Next &rarr;</a>
            @else
                <span class="disabled">Next &rarr;</span>
            @endif
        </nav>
    @endif
@endsection
