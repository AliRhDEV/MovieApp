@extends('layouts.app')

@section('title', __('My Watchlist'))
@section('container', 'container-social')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'bookmark']) {{ __('Watchlist') }}</span>
            <h1>{{ __('My Watchlist') }}</h1>
            <p class="page-subtitle">{{ __('Movies you want to watch. Mark one as watched to move it to your history.') }}</p>
        </div>
        <div class="btn-group">
            @if($items->isNotEmpty())
                <a class="btn btn-primary" href="{{ route('pick.show', ['source' => 'watchlist']) }}">
                    @include('partials.icon', ['name' => 'film']) {{ __('Pick for me') }}
                </a>
            @endif
            <a class="btn btn-secondary" href="{{ route('history.index') }}">
                @include('partials.icon', ['name' => 'history']) {{ __('Watch history') }}
            </a>
        </div>
    </header>

    @if(session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    @if($items->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'bookmark'])</span>
            <p>
                {{ __('Your watchlist is empty.') }} <a href="{{ route('movies.index') }}">{{ __('Browse movies') }}</a>
                {{ __('to find something to watch.') }}
            </p>
        </div>
    @else
        <div class="stack poster-tiles">
            @foreach($items as $item)
                @php($movie = $item->movie)
                <article class="media-row poster-tile">
                    <a class="thumb" href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}" tabindex="-1" aria-hidden="true">
                        @if($movie->poster_path)
                            <img loading="lazy"
                                 src="https://image.tmdb.org/t/p/w342{{ $movie->poster_path }}"
                                 alt="{{ __('Poster for :title', ['title' => $movie->title]) }}">
                        @else
                            <div class="poster-fallback s-titlecard">
                                @include('partials.icon', ['name' => 'film'])
                                <span class="s-titlecard-title">{{ $movie->title }}</span>
                            </div>
                        @endif
                    </a>

                    <div class="body">
                        <h2><a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">{{ $movie->title }}</a></h2>
                        <p class="meta">
                            <span>{{ $movie->release_date?->format('Y') ?? __('Release date unknown') }}</span>
                            <span class="dot"></span>
                            <span>{{ $movie->runtime ? __(':minutes min', ['minutes' => $movie->runtime]) : __('Runtime unknown') }}</span>
                        </p>
                        <p class="meta faint">{{ __('Added :time', ['time' => $item->created_at->diffForHumans()]) }}</p>
                    </div>

                    <div class="row-actions">
                        <form method="POST" action="{{ route('watchlist.watched', ['item' => $item->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">
                                @include('partials.icon', ['name' => 'check']) {{ __('Mark as watched') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('watchlist.destroy', ['item' => $item->id]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-ghost btn-sm">
                                @include('partials.icon', ['name' => 'trash']) {{ __('Remove') }}
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        @include('partials.simple-pager', ['paginator' => $items])
    @endif
@endsection
