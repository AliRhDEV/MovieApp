@extends('layouts.app')

@section('title', __('Pick for me'))
@section('container', 'container-narrow')

@php
    $baseParams = array_filter([
        'source' => $source,
        'list_id' => $list?->id,
        'genre' => $genre,
        'max_runtime' => $maxRuntime,
        'rewatch' => $rewatch ? 1 : null,
    ], fn ($value) => $value !== null);
@endphp

@section('content')
    @push('styles')
        <style>
            /* A short "shuffle" flourish when a new pick lands (UI-1), skipped for reduced motion. */
            @media (prefers-reduced-motion: no-preference) {
                .pick-card { animation: pick-shuffle 0.4s ease-out; }
                @keyframes pick-shuffle {
                    0% { opacity: 0; transform: translateY(8px) scale(0.98); }
                    100% { opacity: 1; transform: translateY(0) scale(1); }
                }
            }
        </style>
    @endpush

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'film']) {{ __('Pick for me') }}</span>
            <h1>{{ $source === 'list' ? __('From ":title"', ['title' => $list->title]) : __('From your watchlist') }}</h1>
        </div>
    </header>

    <details class="filter-panel" open>
        <summary>
            <div>
                <h2>{{ __('Filters') }}</h2>
                <p>{{ __('Narrow the pick by genre, runtime, or allow movies you\'ve already watched.') }}</p>
            </div>
            @include('partials.icon', ['name' => 'chevron-down', 'class' => 'chevron'])
        </summary>

        <form method="GET" action="{{ route('pick.show') }}">
            <input type="hidden" name="source" value="{{ $source }}">
            @if($list)
                <input type="hidden" name="list_id" value="{{ $list->id }}">
            @endif

            <div class="form-grid">
                <div>
                    <label for="genre">{{ __('Genre') }}</label>
                    <select name="genre" id="genre">
                        <option value="">{{ __('Any genre') }}</option>
                        @foreach(config('movies.genres') as $id => $name)
                            <option value="{{ $id }}" @selected((string) $genre === (string) $id)>{{ __($name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="max_runtime">{{ __('Max runtime (minutes)') }}</label>
                    <input type="number" id="max_runtime" name="max_runtime" min="60" max="300"
                           value="{{ $maxRuntime }}" placeholder="{{ __('No limit') }}">
                </div>
                <div>
                    <label for="rewatch">
                        <input type="checkbox" id="rewatch" name="rewatch" value="1" @checked($rewatch)>
                        {{ __('Include movies I\'ve already watched') }}
                    </label>
                </div>
            </div>

            <button class="btn btn-primary" type="submit">{{ __('Apply filters') }}</button>
        </form>
    </details>

    @if($movie)
        <article class="media-row pick-card">
            <div class="thumb">
                @if($movie->poster_path)
                    <img loading="lazy"
                         src="https://image.tmdb.org/t/p/w342{{ $movie->poster_path }}"
                         alt="{{ __('Poster for :title', ['title' => $movie->title]) }}">
                @else
                    <div class="poster-fallback">{{ __('No poster') }}</div>
                @endif
            </div>
            <div class="body">
                <h2>{{ $movie->title }}</h2>
                @if($movie->runtime)
                    <p class="meta">{{ __(':minutes min', ['minutes' => $movie->runtime]) }}</p>
                @endif

                <div class="btn-group">
                    <a class="btn btn-primary"
                       href="{{ route('pick.show', $baseParams + ['exclude' => $movie->id]) }}">
                        @include('partials.icon', ['name' => 'sliders']) {{ __('Re-roll') }}
                    </a>

                    @if($watchlistItemId)
                        <form method="POST" action="{{ route('watchlist.watched', $watchlistItemId) }}">
                            @csrf
                            <button class="btn btn-secondary" type="submit">
                                @include('partials.icon', ['name' => 'check']) {{ __('Mark as watched') }}
                            </button>
                        </form>
                    @endif

                    <a class="btn btn-secondary" href="{{ route('movies.show', $movie->tmdb_id) }}">
                        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-right'])</span> {{ __('Open movie') }}
                    </a>
                </div>
            </div>
        </article>
    @else
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'film'])</span>
            <p>
                {{ __('Nothing matches these filters.') }}
                <a href="{{ route('pick.show', ['source' => $source, 'list_id' => $list?->id]) }}">{{ __('Clear filters') }}</a>
                {{ __('to try again.') }}
            </p>
        </div>
    @endif
@endsection
