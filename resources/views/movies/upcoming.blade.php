@extends('layouts.app')

@section('title', __('Upcoming Movies'))

@section('content')
    <header class="page-header page-intro">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'calendar']) {{ __('Coming soon') }}</span>
            <h1>{{ __('Upcoming Movies') }}</h1>
            <p class="page-subtitle">{{ __('The most anticipated movies coming soon.') }}</p>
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
        <p class="alert alert-error" role="alert">{{ $error }}</p>
    @elseif(count($movies) === 0)
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'calendar'])</span>
            <p>{{ __('No upcoming movies found. Please check back later.') }}</p>
        </div>
    @else
        <div class="movie-grid upcoming-grid">
            @foreach($movies as $movie)
                @php
                    $releaseDate = \Illuminate\Support\Carbon::parse($movie['release_date']);
                    $daysLeft = (int) now()->startOfDay()->diffInDays($releaseDate->copy()->startOfDay());
                    $detailsUrl = route('movies.show', ['id' => $movie['id']]);
                    $title = $movie['title'] ?? __('Untitled');
                @endphp
                <article class="movie-card">
                    <a class="poster-wrap" href="{{ $detailsUrl }}" tabindex="-1" aria-hidden="true">
                        @if(!empty($movie['poster_path']))
                            <img loading="lazy"
                                 src="https://image.tmdb.org/t/p/w342{{ $movie['poster_path'] }}"
                                 alt="{{ __('Poster for :title', ['title' => $title]) }}">
                        @else
                            <div class="poster-fallback">
                                @include('partials.icon', ['name' => 'image'])
                                {{ __('No poster available') }}
                            </div>
                        @endif
                        <span class="overlay">
                            <span class="overlay-text">{{ \Illuminate\Support\Str::limit(($movie['overview'] ?? '') ?: __('No overview available.'), 140) }}</span>
                        </span>
                    </a>
                    <div class="card-body">
                        <h3><a href="{{ $detailsUrl }}">{{ $title }}</a></h3>
                        <p class="card-meta">
                            <span class="release-badge">{{ $releaseDate->translatedFormat('M j, Y') }}</span>
                            <span>{{ trans_choice('in :count day|in :count days', $daysLeft) }}</span>
                            {{-- S3-19 FR-8: a calendar icon per card, same export as the movie page. --}}
                            <a class="btn btn-ghost btn-sm" href="{{ route('movies.calendar.ics', $movie['id']) }}"
                               aria-label="{{ __('Add :title release to calendar', ['title' => $title]) }}" title="{{ __('Add to calendar') }}">
                                @include('partials.icon', ['name' => 'calendar'])
                            </a>
                        </p>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if(!$error && $totalPages > 1)
        <nav class="pager" aria-label="{{ __('Pages') }}">
            @if($page > 1)
                <a href="{{ route('movies.upcoming', ['page' => $page - 1]) }}" rel="prev"><span class="dir-arrow" aria-hidden="true">&larr;</span> {{ __('Previous') }}</a>
            @else
                <span class="disabled"><span class="dir-arrow" aria-hidden="true">&larr;</span> {{ __('Previous') }}</span>
            @endif

            <span class="page-status">{{ __('Page :current of :last', ['current' => $page, 'last' => $totalPages]) }}</span>

            @if($page < $totalPages)
                <a href="{{ route('movies.upcoming', ['page' => $page + 1]) }}" rel="next">{{ __('Next') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></a>
            @else
                <span class="disabled">{{ __('Next') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></span>
            @endif
        </nav>
    @endif
@endsection
