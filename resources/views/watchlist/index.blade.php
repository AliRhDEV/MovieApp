@extends('layouts.app')

@section('title', 'My Watchlist')
@section('container', 'container-narrow')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'bookmark']) Watchlist</span>
            <h1>My Watchlist</h1>
            <p class="page-subtitle">Movies you want to watch. Mark one as watched to move it to your history.</p>
        </div>
        <div class="btn-group">
            @if($items->isNotEmpty())
                <a class="btn btn-primary" href="{{ route('pick.show', ['source' => 'watchlist']) }}">
                    @include('partials.icon', ['name' => 'film']) Pick for me
                </a>
            @endif
            <a class="btn btn-secondary" href="{{ route('history.index') }}">
                @include('partials.icon', ['name' => 'history']) Watch history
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
                Your watchlist is empty. <a href="{{ route('movies.index') }}">Browse movies</a>
                to find something to watch.
            </p>
        </div>
    @else
        <div class="stack">
            @foreach($items as $item)
                @php($movie = $item->movie)
                <article class="media-row">
                    <div class="thumb">
                        @if($movie->poster_path)
                            <img loading="lazy"
                                 src="https://image.tmdb.org/t/p/w185{{ $movie->poster_path }}"
                                 alt="Poster for {{ $movie->title }}">
                        @else
                            <div class="poster-fallback">No poster</div>
                        @endif
                    </div>

                    <div class="body">
                        <h2><a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">{{ $movie->title }}</a></h2>
                        <p class="meta">
                            <span>{{ $movie->release_date?->format('Y') ?? 'Release date unknown' }}</span>
                            <span class="dot"></span>
                            <span>{{ $movie->runtime ? $movie->runtime.' min' : 'Runtime unknown' }}</span>
                        </p>
                        <p class="meta faint">Added {{ $item->created_at->diffForHumans() }}</p>
                    </div>

                    <div class="row-actions">
                        <form method="POST" action="{{ route('watchlist.watched', ['item' => $item->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">
                                @include('partials.icon', ['name' => 'check']) Mark as watched
                            </button>
                        </form>
                        <form method="POST" action="{{ route('watchlist.destroy', ['item' => $item->id]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-ghost btn-sm">
                                @include('partials.icon', ['name' => 'trash']) Remove
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        @include('partials.simple-pager', ['paginator' => $items])
    @endif
@endsection
