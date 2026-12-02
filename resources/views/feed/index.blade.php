@extends('layouts.app')

@section('title', __('Feed'))
@section('container', 'container-social')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'activity']) {{ __('Activity') }}</span>
            <h1>{{ __('Feed') }}</h1>
            <p class="page-subtitle">{{ __('Recent reviews and public lists from the members you follow.') }}</p>
        </div>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="feed-layout {{ $suggestions->isNotEmpty() ? 'has-aside' : '' }}">
        <div class="feed-aside">
            @include('feed.partials.who-to-follow')
        </div>

        <div class="feed-main">
            @if($activities->isEmpty())
                <div class="empty-state">
                    <span class="empty-icon">@include('partials.icon', ['name' => 'users'])</span>
                    @if($followingCount === 0)
                        <p>
                            {{ __('You are not following anyone yet. Open a member\'s profile and press Follow, for example from the') }}
                            <a href="{{ route('lists.public') }}">{{ __('public lists') }}</a> {{ __('page, and their activity will appear here.') }}
                        </p>
                    @else
                        <p>
                            {{ __('Nothing to show yet. The members you follow have not shared any public reviews or lists.') }}
                        </p>
                    @endif
                </div>
            @else
                <div class="timeline feed-timeline">
                    @foreach($activities as $activity)
                        @php($item = $activity['item'])
                        <article class="activity feed-item feed-item-{{ $activity['type'] === 'review' ? 'review' : 'list' }}">
                            {{-- Who did it: avatar with a small icon for the kind of activity. Not a link, so the name link stays the only one. --}}
                            <span class="feed-who" aria-hidden="true">
                                @if($item->user->avatar_path)
                                    <img class="avatar" src="{{ asset('storage/'.$item->user->avatar_path) }}" alt="">
                                @else
                                    <span class="avatar">{{ mb_strtoupper(mb_substr($item->user->name, 0, 1)) }}</span>
                                @endif
                                @if($activity['type'] === 'review')
                                    <span class="activity-icon">@include('partials.icon', ['name' => 'star'])</span>
                                @else
                                    <span class="activity-icon blue">@include('partials.icon', ['name' => 'list'])</span>
                                @endif
                            </span>

                            @if($activity['type'] === 'review')
                                <div class="activity-body">
                                    <p class="meta">
                                        <a href="{{ route('users.show', ['user' => $item->user->id]) }}">{{ $item->user->name }}</a>
                                        {{ __('reviewed') }} &middot; {{ $activity['at']->diffForHumans() }}
                                    </p>
                                    <h2>
                                        <a href="{{ route('movies.show', ['id' => $item->movie->tmdb_id]) }}">{{ $item->movie->title }}</a>
                                        <span class="badge badge-accent">{{ $item->rating }}/5</span>
                                    </h2>
                                    <p class="feed-stars stars" aria-hidden="true">{{ str_repeat('★', (int) $item->rating) }}<span class="off">{{ str_repeat('★', max(0, 5 - (int) $item->rating)) }}</span></p>
                                    <x-review-body :review="$item" :limit="300" body-class="text" />
                                </div>
                                <a class="feed-poster" href="{{ route('movies.show', ['id' => $item->movie->tmdb_id]) }}" tabindex="-1" aria-hidden="true">
                                    @include('users.partials.poster', ['movie' => $item->movie])
                                </a>
                            @else
                                <div class="activity-body">
                                    <p class="meta">
                                        <a href="{{ route('users.show', ['user' => $item->user->id]) }}">{{ $item->user->name }}</a>
                                        {{ __('created a public list') }} &middot; {{ $activity['at']->diffForHumans() }}
                                    </p>
                                    <h2><a href="{{ route('lists.show', ['list' => $item->id]) }}">{{ $item->title }}</a></h2>
                                    <p class="meta">@include('partials.icon', ['name' => 'film']) {{ trans_choice(':count movie|:count movies', $item->movies_count) }}</p>
                                    @if($item->description)
                                        <p class="text">{{ \Illuminate\Support\Str::limit($item->description, 300) }}</p>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                @include('partials.simple-pager', ['paginator' => $activities])
            @endif
        </div>
    </div>
@endsection
