@extends('layouts.app')

@section('title', 'Notifications')
@section('container', 'container-narrow')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'bell']) Inbox</span>
            <h1>Notifications</h1>
            <p class="page-subtitle">{{ $unreadCount }} unread</p>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button class="btn btn-secondary" type="submit">
                    @include('partials.icon', ['name' => 'check']) Mark all as read
                </button>
            </form>
        @endif
    </header>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if($notifications->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'bell'])</span>
            <p>No notifications yet. You will see new followers and likes on your reviews here.</p>
        </div>
    @else
        <ul class="notif-list">
            @foreach($notifications as $notification)
                @php
                    $data = $notification->data;
                    $kind = $data['kind'] ?? null;
                    $actorExists = in_array((int) ($data['actor_id'] ?? 0), $activeActorIds, true);
                @endphp
                <li class="notif {{ $notification->read_at ? '' : 'unread' }}">
                    @if($kind === 'new_follower')
                        <span class="activity-icon blue">@include('partials.icon', ['name' => 'user'])</span>
                    @elseif($kind === 'review_liked')
                        <span class="activity-icon red">@include('partials.icon', ['name' => 'heart'])</span>
                    @elseif($kind === 'badge_earned')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'star'])</span>
                    @else
                        <span class="activity-icon">@include('partials.icon', ['name' => 'bell'])</span>
                    @endif

                    <div class="notif-body">
                        @if($kind === 'new_follower')
                            @if($actorExists)
                                <a href="{{ route('users.show', ['user' => $data['actor_id']]) }}">{{ $data['actor_name'] ?? 'Member' }}</a>
                            @else
                                A deleted member
                            @endif
                            followed you.
                        @elseif($kind === 'review_liked')
                            @if($actorExists)
                                <a href="{{ route('users.show', ['user' => $data['actor_id']]) }}">{{ $data['actor_name'] ?? 'Member' }}</a>
                            @else
                                A deleted member
                            @endif
                            liked your review of
                            @if(!empty($data['movie_tmdb_id']))
                                <a href="{{ route('movies.show', ['id' => $data['movie_tmdb_id']]) }}">{{ $data['movie_title'] ?? 'a movie' }}</a>.
                            @else
                                {{ $data['movie_title'] ?? 'a movie' }}.
                            @endif
                        @elseif(!empty($data['message']))
                            {{-- Notifications saved with only a message, e.g. the demo seeder's sample. --}}
                            {{ $data['message'] }}
                        @else
                            You have a new notification.
                        @endif

                        @unless($notification->read_at)
                            <span class="new">New</span>
                        @endunless
                        <div class="time">{{ $notification->created_at->diffForHumans() }}</div>
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $notifications->links('partials.simple-pager') }}
    @endif
@endsection
