@extends('layouts.app')

@section('title', $list->title)
@section('container', 'container-narrow')

@section('content')
    @can('update', $list)
        <a class="back-link" href="{{ route('lists.index') }}">
            @include('partials.icon', ['name' => 'arrow-left']) Back to my lists
        </a>
    @endcan

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <header class="page-header">
        <div>
            <h1>
                {{ $list->title }}
                <span class="badge {{ $list->is_public ? 'badge-public' : 'badge-private' }}">{{ $list->is_public ? 'Public' : 'Private' }}</span>
            </h1>
            <p class="meta" style="margin-top:10px;">
                <span>By <a href="{{ route('users.show', $list->user) }}">{{ $list->user->name }}</a></span>
                <span class="dot"></span>
                <span>{{ $movies->total() }} {{ \Illuminate\Support\Str::plural('movie', $movies->total()) }}</span>
            </p>
            @if($list->description)
                <p class="page-subtitle">{{ $list->description }}</p>
            @endif
        </div>

        <div class="btn-group">
            @if($movies->isNotEmpty())
                <a class="btn btn-primary" href="{{ route('pick.show', ['source' => 'list', 'list_id' => $list->id]) }}">
                    @include('partials.icon', ['name' => 'film']) Pick for me
                </a>
            @endif

            @can('update', $list)
                <a class="btn btn-secondary" href="{{ route('lists.edit', $list) }}">
                    @include('partials.icon', ['name' => 'edit']) Edit
                </a>
                <form method="POST" action="{{ route('lists.destroy', $list) }}"
                      onsubmit="return confirm('Delete this list? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger" type="submit">
                        @include('partials.icon', ['name' => 'trash']) Delete
                    </button>
                </form>
            @endcan
        </div>
    </header>

    @if($movies->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'film'])</span>
            <p>
                This list has no movies yet.
                @can('update', $list)
                    Open any movie's details page to add it here.
                @endcan
            </p>
        </div>
    @else
        <div class="stack">
            @foreach($movies as $movie)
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
                        <h3><a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">{{ $movie->title }}</a></h3>
                        <p class="meta">{{ $movie->release_date ? \Illuminate\Support\Carbon::parse($movie->release_date)->format('Y') : 'Year not available' }}</p>
                    </div>
                    @can('update', $list)
                        <div class="row-actions">
                            <form method="POST" action="{{ route('lists.movies.destroy', [$list, $movie]) }}"
                                  onsubmit="return confirm('Remove this movie from the list?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-ghost btn-sm" type="submit">
                                    @include('partials.icon', ['name' => 'trash']) Remove
                                </button>
                            </form>
                        </div>
                    @endcan
                </article>
            @endforeach
        </div>

        {{ $movies->links('partials.simple-pager') }}
    @endif
@endsection
