@extends('layouts.app')

@section('title', $list->title)
@section('container', 'container-narrow')

@section('content')
    @can('update', $list)
        <a class="back-link" href="{{ route('lists.index') }}">
            <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to my lists') }}
        </a>
    @endcan

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <header class="page-header">
        <div>
            <h1>
                {{ $list->title }}
                <span class="badge {{ $list->is_public ? 'badge-public' : 'badge-private' }}">{{ $list->is_public ? __('Public') : __('Private') }}</span>
            </h1>
            <p class="meta" style="margin-top:10px;">
                <span>{{ __('By') }} <a href="{{ route('users.show', $list->user) }}">{{ $list->user->name }}</a></span>
                <span class="dot"></span>
                <span>{{ trans_choice(':count movie|:count movies', $movies->total()) }}</span>
            </p>
            @if($list->description)
                <p class="page-subtitle">{{ $list->description }}</p>
            @endif
        </div>

        <div class="btn-group">
            @if($movies->isNotEmpty())
                <a class="btn btn-primary" href="{{ route('pick.show', ['source' => 'list', 'list_id' => $list->id]) }}">
                    @include('partials.icon', ['name' => 'film']) {{ __('Pick for me') }}
                </a>
            @endif

            @can('update', $list)
                <a class="btn btn-secondary" href="{{ route('lists.edit', $list) }}">
                    @include('partials.icon', ['name' => 'edit']) {{ __('Edit') }}
                </a>
                <form method="POST" action="{{ route('lists.destroy', $list) }}"
                      onsubmit="return confirm(@js(__('Delete this list? This cannot be undone.')));">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger" type="submit">
                        @include('partials.icon', ['name' => 'trash']) {{ __('Delete') }}
                    </button>
                </form>
            @endcan
        </div>
    </header>

    @if($movies->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'film'])</span>
            <p>
                {{ __('This list has no movies yet.') }}
                @can('update', $list)
                    {{ __('Open any movie\'s details page to add it here.') }}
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
                                 alt="{{ __('Poster for :title', ['title' => $movie->title]) }}">
                        @else
                            <div class="poster-fallback">{{ __('No poster') }}</div>
                        @endif
                    </div>
                    <div class="body">
                        <h3><a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">{{ $movie->title }}</a></h3>
                        <p class="meta">{{ $movie->release_date ? \Illuminate\Support\Carbon::parse($movie->release_date)->format('Y') : __('Year not available') }}</p>
                    </div>
                    @can('update', $list)
                        <div class="row-actions">
                            <form method="POST" action="{{ route('lists.movies.destroy', [$list, $movie]) }}"
                                  onsubmit="return confirm(@js(__('Remove this movie from the list?')));">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-ghost btn-sm" type="submit">
                                    @include('partials.icon', ['name' => 'trash']) {{ __('Remove') }}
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
