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
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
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
                <span>{{ trans_choice(':count movie|:count movies', $items->total()) }}</span>
            </p>
            @if($list->description)
                <p class="page-subtitle">{{ $list->description }}</p>
            @endif
            @if($collaborators->isNotEmpty())
                {{-- Editor avatars under the title (S3-36 UI-1). --}}
                <div class="avatar-stack" aria-label="{{ __('Editors') }}">
                    @foreach($collaborators as $editor)
                        @if($editor->avatar_path)
                            <img class="avatar avatar-sm" src="{{ asset('storage/'.$editor->avatar_path) }}" alt="{{ $editor->name }}" title="{{ $editor->name }}">
                        @else
                            <span class="avatar avatar-sm" aria-hidden="true" title="{{ $editor->name }}">{{ mb_strtoupper(mb_substr($editor->name, 0, 1)) }}</span>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        <div class="btn-group">
            @if($items->isNotEmpty())
                <a class="btn btn-primary" href="{{ route('pick.show', ['source' => 'list', 'list_id' => $list->id]) }}">
                    @include('partials.icon', ['name' => 'film']) {{ __('Pick for me') }}
                </a>
            @endif

            @can('manage', $list)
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
            @elsecan('leave', $list)
                <form method="POST" action="{{ route('lists.leave', $list) }}"
                      onsubmit="return confirm(@js(__('Leave this list? You will lose editor access.')));">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-secondary" type="submit">
                        @include('partials.icon', ['name' => 'logout']) {{ __('Leave') }}
                    </button>
                </form>
            @endcan
        </div>
    </header>

    @can('manage', $list)
        @include('lists.partials.share-panel')
    @endcan

    @if($items->isEmpty())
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
            @foreach($items as $item)
                @php $movie = $item->movie; @endphp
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
                        {{-- Who added this movie (S3-36 FR-4); "a former member" once that account is gone (BR-3):
                             added_by is always set when an item is created, and only ever turns null again via the
                             column's nullOnDelete, so a null here always means the adder's account is gone. --}}
                        <p class="meta text-sm">{{ $item->adder ? __('Added by :name', ['name' => $item->adder->name]) : __('Added by a former member') }}</p>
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

        {{ $items->links('partials.simple-pager') }}
    @endif
@endsection
