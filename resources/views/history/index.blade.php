@extends('layouts.app')

@section('title', __('Watch History'))
@section('container', 'container-narrow')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'history']) {{ __('History') }}</span>
            <h1>{{ __('Watch History') }}</h1>
            <p class="page-subtitle">{{ __('Every time you marked a movie as watched, newest first.') }}</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('stats.year') }}">
            @include('partials.icon', ['name' => 'activity']) {{ __('My year in movies') }}
        </a>
    </header>

    @if($entries->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'history'])</span>
            <p>
                {{ __('You have not watched anything yet. Add movies to your') }}
                <a href="{{ route('watchlist.index') }}">{{ __('watchlist') }}</a>
                {{ __('and mark them as watched.') }}
            </p>
        </div>
    @else
        <div class="stack">
            @foreach($entries as $entry)
                @php($movie = $entry->movie)
                <article class="media-row">
                    <div class="thumb">
                        @if($movie->poster_path)
                            <img loading="lazy"
                                 src="https://image.tmdb.org/t/p/w185{{ $movie->poster_path }}"
                                 alt="{{ __('Poster for :title', ['title' => $movie->title]) }}">
                        @else
                            <div class="poster-fallback">{{ __('No poster') }}</div>
                        @endif
                    </div>

                    <div class="body">
                        <h2><a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">{{ $movie->title }}</a></h2>
                        <p class="meta">
                            <span>{{ $movie->release_date?->format('Y') ?? __('Release date unknown') }}</span>
                            <span class="dot"></span>
                            <span>{{ $movie->runtime ? __(':minutes min', ['minutes' => $movie->runtime]) : __('Runtime unknown') }}</span>
                        </p>
                        <p class="meta faint">
                            {{ __('Watched on :date', ['date' => $entry->watched_at->translatedFormat('j M Y, H:i')]) }}
                            ({{ $entry->watched_at->diffForHumans() }})
                        </p>
                    </div>

                    <span class="badge badge-success">@include('partials.icon', ['name' => 'check']) {{ __('Watched') }}</span>
                </article>
            @endforeach
        </div>

        @include('partials.simple-pager', ['paginator' => $entries])
    @endif
@endsection
