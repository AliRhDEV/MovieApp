@extends('layouts.app')

@section('title', ucfirst($kind).' | '.$profileUser->name)
@section('container', 'container-narrow')

@section('content')
    <a class="back-link" href="{{ route('users.show', ['user' => $profileUser->id]) }}">
        @include('partials.icon', ['name' => 'arrow-left']) Back to profile
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'users']) Connections</span>
            <h1>{{ $kind === 'followers' ? 'Followers of '.$profileUser->name : $profileUser->name.' is following' }}</h1>
            <p class="page-subtitle">{{ $users->total() }} {{ $kind === 'followers' ? ($users->total() === 1 ? 'follower' : 'followers') : 'following' }}</p>
        </div>
    </header>

    <nav class="tabs" aria-label="Profile connections">
        <a href="{{ route('users.followers', ['user' => $profileUser->id]) }}"
           @if($kind === 'followers') aria-current="page" @endif>Followers</a>
        <a href="{{ route('users.following', ['user' => $profileUser->id]) }}"
           @if($kind !== 'followers') aria-current="page" @endif>Following</a>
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
                <p>{{ $kind === 'followers' ? 'No followers yet.' : 'Not following anyone yet.' }}</p>
            </div>
        @endforelse
    </div>

    {{ $users->links('partials.simple-pager') }}
@endsection
