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
                    $newKinds = ['movie_night_invited', 'movie_night_response', 'movie_night_voting_opened', 'movie_night_confirmed', 'movie_night_cancelled', 'discussion_message'];
                @endphp
                <li class="notif {{ $notification->read_at ? '' : 'unread' }}">
                    @if($kind === 'new_follower')
                        <span class="activity-icon blue">@include('partials.icon', ['name' => 'user'])</span>
                    @elseif($kind === 'review_liked')
                        <span class="activity-icon red">@include('partials.icon', ['name' => 'heart'])</span>
                    @elseif($kind === 'badge_earned')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'star'])</span>
                    @elseif($kind === 'movie_night_invited')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'calendar'])</span>
                    @elseif($kind === 'movie_night_response')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'check'])</span>
                    @elseif($kind === 'movie_night_voting_opened')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'list'])</span>
                    @elseif($kind === 'movie_night_confirmed')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'film'])</span>
                    @elseif($kind === 'movie_night_cancelled')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'trash'])</span>
                    @elseif($kind === 'discussion_message')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'message'])</span>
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
                        @elseif(in_array($kind, $newKinds, true))
                            <a href="{{ route('notifications.open', $notification->id) }}">
                                @if($kind === 'movie_night_invited')
                                    {{ $data['actor_name'] ?? 'Someone' }} invited you to {{ $data['night_title'] ?? 'a movie night' }}
                                    @if(!empty($data['starts_at']))
                                        on {{ \Illuminate\Support\Carbon::parse($data['starts_at'])->format('D j M, H:i') }}
                                    @endif
                                    .
                                @elseif($kind === 'movie_night_response')
                                    @if(($data['response'] ?? null) === 'declined')
                                        {{ $data['actor_name'] ?? 'Someone' }} can't make it to {{ $data['night_title'] ?? 'your movie night' }}.
                                    @else
                                        {{ $data['actor_name'] ?? 'Someone' }} is going to {{ $data['night_title'] ?? 'your movie night' }}.
                                    @endif
                                @elseif($kind === 'movie_night_voting_opened')
                                    Voting is open for {{ $data['night_title'] ?? 'your movie night' }}.
                                    @if(!empty($data['voting_closes_at']))
                                        Closes {{ \Illuminate\Support\Carbon::parse($data['voting_closes_at'])->format('D j M, H:i') }}.
                                    @endif
                                @elseif($kind === 'movie_night_confirmed')
                                    {{ $data['night_title'] ?? 'Movie night' }}: you are watching {{ $data['movie_title'] ?? 'the selected movie' }}.
                                @elseif($kind === 'movie_night_cancelled')
                                    {{ $data['night_title'] ?? 'A movie night' }} was cancelled by {{ $data['actor_name'] ?? 'the host' }}.
                                @elseif($kind === 'discussion_message')
                                    {{ $data['count'] ?? 1 }} new {{ ($data['count'] ?? 1) === 1 ? 'message' : 'messages' }} in {{ $data['room_name'] ?? 'a discussion' }}.
                                @endif
                            </a>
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
