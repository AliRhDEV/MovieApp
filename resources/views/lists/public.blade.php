@extends('layouts.app')

@section('title', __('Public Lists'))

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'globe']) {{ __('Community') }}</span>
            <h1>{{ __('Public lists') }}</h1>
            <p class="page-subtitle">{{ __('Movie lists shared by members of the community.') }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('leaderboard.index') }}">{{ __('Top reviewers') }}</a>
            <a class="btn btn-secondary" href="{{ route('lists.index') }}">{{ __('My lists') }}</a>
        </div>
    </header>

    <form method="GET" action="{{ route('lists.public') }}" class="search-bar" role="search" style="margin-bottom:28px;">
        @include('partials.icon', ['name' => 'search', 'class' => 'search-icon'])
        <input type="text" name="search" value="{{ $search }}" maxlength="100"
               placeholder="{{ __('Search lists by title') }}" aria-label="{{ __('Search lists by title') }}">
        @if($search !== '')
            <a class="btn btn-ghost" href="{{ route('lists.public') }}">{{ __('Clear') }}</a>
        @endif
        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>
    </form>
    @error('search') <div class="alert alert-error" role="alert">{{ $message }}</div> @enderror

    @if($lists->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'globe'])</span>
            <p>
                @if($search !== '')
                    {{ __('No public lists match ":search".', ['search' => $search]) }}
                @else
                    {{ __('No public lists yet. Make one of your lists public to share it here.') }}
                @endif
            </p>
        </div>
    @else
        <div class="grid-cards">
            @foreach($lists as $list)
                <article class="card card-link">
                    <h2 class="card-title"><a href="{{ route('lists.show', $list) }}">{{ $list->title }}</a></h2>
                    <p class="meta">
                        <span>{{ __('By') }} <a href="{{ route('users.show', $list->user) }}">{{ $list->user->name }}</a></span>
                        <span class="dot"></span>
                        <span>{{ trans_choice(':count movie|:count movies', $list->movies_count) }}</span>
                    </p>
                    @if($list->description)
                        <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($list->description, 120) }}</p>
                    @endif
                </article>
            @endforeach
        </div>

        {{ $lists->links('partials.simple-pager') }}
    @endif
@endsection
