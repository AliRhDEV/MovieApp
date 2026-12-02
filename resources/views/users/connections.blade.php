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

    @include('users.partials.profile-tabs', ['profileUser' => $profileUser, 'current' => $kind === 'followers' ? 'followers' : 'following'])

    <div class="stack person-grid-cards">
        @forelse ($users as $member)
            <article class="person-row">
                @if($member->is_profile_public && $member->avatar_path)
                    <img class="avatar" src="{{ asset('storage/'.$member->avatar_path) }}" alt="">
                @else
                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                @endif
                <a class="name" href="{{ route('users.show', ['user' => $member->id]) }}">{{ $member->name }}</a>
                <span class="person-row-go dir-arrow" aria-hidden="true">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </article>
        @empty
            <div class="empty-state" style="grid-column:1/-1;">
                <span class="empty-icon">@include('partials.icon', ['name' => 'users'])</span>
                <p>{{ $kind === 'followers' ? __('No followers yet.') : __('Not following anyone yet.') }}</p>
            </div>
        @endforelse
    </div>

    {{ $users->links('partials.simple-pager') }}
@endsection
