@extends('layouts.app')

@section('title', __('Top reviewers'))
@section('container', 'container-narrow')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'star']) {{ __('Community') }}</span>
            <h1>{{ __('Top reviewers') }}</h1>
            <p class="page-subtitle">{{ __('2 points for each visible review, plus 1 point for each helpful like it receives.') }}</p>
        </div>
    </header>

    <nav class="tabs" aria-label="{{ __('Leaderboard period') }}">
        @foreach(['week' => __('This week'), 'month' => __('This month'), 'all' => __('All time')] as $value => $label)
            <a href="{{ route('leaderboard.index', ['period' => $value]) }}"
               @if($period === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @error('period') <div class="alert alert-error" role="alert">{{ $message }}</div> @enderror

    @if($topReviewers->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'star'])</span>
            <p>{{ __('No visible reviews in this period yet.') }}</p>
        </div>
    @else
        @if($myRank)
            <p class="card leaderboard-me" aria-label="{{ __('Your rank') }}">
                @include('partials.icon', ['name' => 'user'])
                {{ trans_choice('You: #:position with :count point|You: #:position with :count points', $myRank['score'], ['position' => $myRank['position']]) }}
            </p>
        @endif

        @php $topScore = max(1, (int) $topReviewers->max('score')); @endphp
        <ol class="stack leaderboard-list">
            @foreach($topReviewers as $index => $member)
                @php
                    $position = $index + 1;
                    $medal = [1 => ['gold', '🥇 '.__('Gold')], 2 => ['silver', '🥈 '.__('Silver')], 3 => ['bronze', '🥉 '.__('Bronze')]][$position] ?? null;
                    $isFollowing = in_array((int) $member->id, $followingIds, true);
                    $isMe = (int) $member->id === auth()->id();
                @endphp
                <li>
                    <article class="card leaderboard-row {{ $medal[0] ?? '' }} {{ $isMe ? 'is-me' : '' }}">
                        <span class="leaderboard-position">
                            <span class="leaderboard-rank">#{{ $position }}</span>
                            @if($medal) <span class="leaderboard-medal">{{ $medal[1] }}</span> @endif
                        </span>
                        <div class="leaderboard-member">
                            @if($member->avatar_path)
                                <img class="avatar avatar-sm" src="{{ asset('storage/'.$member->avatar_path) }}" alt="">
                            @else
                                <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                            @endif
                            <div class="leaderboard-name">
                                <a href="{{ route('users.show', ['user' => $member->id]) }}">{{ $member->name }}</a>
                                <span class="muted text-sm">{{ trans_choice(':count review|:count reviews', (int) $member->review_count) }}
                                    · {{ trans_choice(':count like|:count likes', (int) $member->likes_count) }}</span>
                            </div>
                        </div>
                        <div class="leaderboard-stats">
                            <strong>{{ trans_choice(':count point|:count points', (int) $member->score) }}</strong>
                            <span class="s-meter" aria-hidden="true"><span style="width: {{ round((int) $member->score / $topScore * 100) }}%"></span></span>
                        </div>
                        @unless($isMe)
                            <form method="POST" action="{{ $isFollowing ? route('users.unfollow', ['user' => $member->id]) : route('users.follow', ['user' => $member->id]) }}">
                                @csrf
                                @if($isFollowing) @method('DELETE') @endif
                                <button class="btn btn-sm {{ $isFollowing ? 'btn-secondary' : 'btn-primary' }}" type="submit">{{ $isFollowing ? __('Unfollow') : __('Follow') }}</button>
                            </form>
                        @else
                            <span class="badge badge-accent">{{ __('You') }}</span>
                        @endunless
                    </article>
                </li>
            @endforeach
        </ol>
    @endif
@endsection
