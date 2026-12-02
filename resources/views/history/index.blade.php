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
        {{-- Grouped by month on this page (newest first, as the controller sorts it). --}}
        <div class="history-timeline">
            @foreach($entries->groupBy(fn ($entry) => $entry->watched_at->format('Y-m')) as $monthEntries)
                <section class="history-month" aria-labelledby="history-month-{{ $loop->index }}">
                    <h2 class="history-month-title" id="history-month-{{ $loop->index }}">{{ $monthEntries->first()->watched_at->translatedFormat('F Y') }}</h2>
                    <div class="stack">
                        @foreach($monthEntries as $entry)
                            @php($movie = $entry->movie)
                            <article class="media-row history-row">
                                <span class="history-day" aria-hidden="true">
                                    <strong>{{ $entry->watched_at->format('j') }}</strong>
                                    <span>{{ $entry->watched_at->translatedFormat('D') }}</span>
                                </span>
                                <a class="thumb" href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}" tabindex="-1" aria-hidden="true">
                                    @if($movie->poster_path)
                                        <img loading="lazy"
                                             src="https://image.tmdb.org/t/p/w185{{ $movie->poster_path }}"
                                             alt="{{ __('Poster for :title', ['title' => $movie->title]) }}">
                                    @else
                                        <div class="poster-fallback s-titlecard">
                                            @include('partials.icon', ['name' => 'film'])
                                        </div>
                                    @endif
                                </a>

                                <div class="body">
                                    <h3><a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">{{ $movie->title }}</a></h3>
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
                </section>
            @endforeach
        </div>

        @include('partials.simple-pager', ['paginator' => $entries])
    @endif
@endsection
