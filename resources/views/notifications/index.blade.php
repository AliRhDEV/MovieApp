@extends('layouts.app')

@section('title', __('Notifications'))
@section('container', 'container-narrow')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'bell']) {{ __('Inbox') }}</span>
            <h1>{{ __('Notifications') }}</h1>
            <p class="page-subtitle">{{ __(':count unread', ['count' => $unreadCount]) }}</p>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button class="btn btn-secondary" type="submit">
                    @include('partials.icon', ['name' => 'check']) {{ __('Mark all as read') }}
                </button>
            </form>
        @endif
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if($notifications->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'bell'])</span>
            <p>{{ __('No notifications yet. You will see new followers and likes on your reviews here.') }}</p>
        </div>
    @else
        <ul class="notif-list">
            @foreach($notifications as $notification)
                @php
                    // Stored data stays English keys and raw names (S3-31 BR-2); the sentence is built here in the reader's language.
                    $data = $notification->data;
                    $kind = $data['kind'] ?? null;
                    $actorExists = in_array((int) ($data['actor_id'] ?? 0), $activeActorIds, true);
                    $newKinds = ['movie_night_invited', 'movie_night_response', 'movie_night_voting_opened', 'movie_night_confirmed', 'movie_night_cancelled', 'discussion_message', 'list_collaboration_invited'];
                    // Names and titles are escaped here, then placed into the translated sentence with {!! !!}.
                    $actorHtml = $actorExists
                        ? '<a href="'.e(route('users.show', ['user' => $data['actor_id']])).'">'.e($data['actor_name'] ?? __('Member')).'</a>'
                        : e(__('A deleted member'));
                    $actorName = $data['actor_name'] ?? __('Someone');
                    $badgeName = isset($data['badge_key']) ? config('badges.'.$data['badge_key'].'.name') : null;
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
                    @elseif($kind === 'list_collaboration_invited')
                        <span class="activity-icon">@include('partials.icon', ['name' => 'users'])</span>
                    @else
                        <span class="activity-icon">@include('partials.icon', ['name' => 'bell'])</span>
                    @endif

                    <div class="notif-body">
                        @if($kind === 'new_follower')
                            {!! __(':actor followed you.', ['actor' => $actorHtml]) !!}
                        @elseif($kind === 'review_liked')
                            @php
                                $movieTitle = e($data['movie_title'] ?? __('a movie'));
                                $movieHtml = !empty($data['movie_tmdb_id'])
                                    ? '<a href="'.e(route('movies.show', ['id' => $data['movie_tmdb_id']])).'">'.$movieTitle.'</a>'
                                    : $movieTitle;
                            @endphp
                            {!! __(':actor liked your review of :movie.', ['actor' => $actorHtml, 'movie' => $movieHtml]) !!}
                        @elseif($kind === 'badge_earned' && $badgeName)
                            {{ __('You earned the :badge badge!', ['badge' => __($badgeName)]) }}
                        @elseif(in_array($kind, $newKinds, true))
                            <a href="{{ route('notifications.open', $notification->id) }}">
                                @if($kind === 'movie_night_invited')
                                    @if(!empty($data['starts_at']))
                                        {{ __(':name invited you to :night on :date.', [
                                            'name' => $actorName,
                                            'night' => $data['night_title'] ?? __('a movie night'),
                                            'date' => \Illuminate\Support\Carbon::parse($data['starts_at'])->translatedFormat('D j M, H:i'),
                                        ]) }}
                                    @else
                                        {{ __(':name invited you to :night.', ['name' => $actorName, 'night' => $data['night_title'] ?? __('a movie night')]) }}
                                    @endif
                                @elseif($kind === 'movie_night_response')
                                    @if(($data['response'] ?? null) === 'declined')
                                        {{ __(':name can\'t make it to :night.', ['name' => $actorName, 'night' => $data['night_title'] ?? __('your movie night')]) }}
                                    @else
                                        {{ __(':name is going to :night.', ['name' => $actorName, 'night' => $data['night_title'] ?? __('your movie night')]) }}
                                    @endif
                                @elseif($kind === 'movie_night_voting_opened')
                                    {{ __('Voting is open for :night.', ['night' => $data['night_title'] ?? __('your movie night')]) }}
                                    @if(!empty($data['voting_closes_at']))
                                        {{ __('Closes :date.', ['date' => \Illuminate\Support\Carbon::parse($data['voting_closes_at'])->translatedFormat('D j M, H:i')]) }}
                                    @endif
                                @elseif($kind === 'movie_night_confirmed')
                                    {{ __(':night: you are watching :movie.', ['night' => $data['night_title'] ?? __('Movie night'), 'movie' => $data['movie_title'] ?? __('the selected movie')]) }}
                                @elseif($kind === 'movie_night_cancelled')
                                    {{ __(':night was cancelled by :name.', ['night' => $data['night_title'] ?? __('A movie night'), 'name' => $data['actor_name'] ?? __('the host')]) }}
                                @elseif($kind === 'discussion_message')
                                    {{ trans_choice(':count new message in :room.|:count new messages in :room.', (int) ($data['count'] ?? 1), ['room' => $data['room_name'] ?? __('a discussion')]) }}
                                @elseif($kind === 'list_collaboration_invited')
                                    {{ __(':name added you as an editor to :list.', ['name' => $actorName, 'list' => $data['list_title'] ?? __('a list')]) }}
                                @endif
                            </a>
                        @elseif(!empty($data['message']))
                            {{-- Notifications saved with only a message, e.g. the demo seeder's sample. --}}
                            {{ $data['message'] }}
                        @else
                            {{ __('You have a new notification.') }}
                        @endif

                        @unless($notification->read_at)
                            <span class="new">{{ __('New') }}</span>
                        @endunless
                        <div class="time">{{ $notification->created_at->diffForHumans() }}</div>
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $notifications->links('partials.simple-pager') }}
    @endif
@endsection
