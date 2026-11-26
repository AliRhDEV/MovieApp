@extends('layouts.app')

@section('title', ($kind === 'followers' ? __('Followers') : __('Following')).' | '.$profileUser->name)
@section('container', 'container-narrow')

@section('content')
    <a class="back-link" href="{{ route('users.show', ['user' => $profileUser->id]) }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to profile') }}
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'users']) {{ __('Connections') }}</span>
            <h1>{{ $kind === 'followers' ? __('Followers of :name', ['name' => $profileUser->name]) : __(':name is following', ['name' => $profileUser->name]) }}</h1>
            <p class="page-subtitle">{{ $kind === 'followers' ? trans_choice(':count follower|:count followers', $users->total()) : __(':count following', ['count' => $users->total()]) }}</p>
        </div>
    </header>

    <nav class="tabs" aria-label="{{ __('Profile connections') }}">
        <a href="{{ route('users.followers', ['user' => $profileUser->id]) }}"
           @if($kind === 'followers') aria-current="page" @endif>{{ __('Followers') }}</a>
        <a href="{{ route('users.following', ['user' => $profileUser->id]) }}"
           @if($kind !== 'followers') aria-current="page" @endif>{{ __('Following') }}</a>
    </nav>

    <div class="stack">
        @forelse ($users as $member)
            <article class="person-row">
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                <a class="name" href="{{ route('users.show', ['user' => $member->id]) }}">{{ $member->name }}</a>
            </article>
        @empty
            <div class="empty-state">
                <span class="empty-icon">@include('partials.icon', ['name' => 'users'])</span>
                <p>{{ $kind === 'followers' ? __('No followers yet.') : __('Not following anyone yet.') }}</p>
            </div>
        @endforelse
    </div>

    {{ $users->links('partials.simple-pager') }}
@endsection
