@extends('layouts.app')

@section('title', __('Top reviewers'))
@section('container', 'container-narrow')

@push('styles')
<style>
    .leaderboard-row { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
    .leaderboard-position { min-width: 4.5rem; font-weight: 700; }
    .leaderboard-member { display: flex; align-items: center; gap: .75rem; flex: 1 1 12rem; min-width: 0; }
    .leaderboard-member a { overflow-wrap: anywhere; }
    .leaderboard-stats { flex: 1 1 10rem; }
    .leaderboard-row.gold { border: 2px solid var(--medal-gold); }
    .leaderboard-row.silver { border: 2px solid var(--medal-silver); }
    .leaderboard-row.bronze { border: 2px solid var(--medal-bronze); }
</style>
@endpush

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">{{ __('Community') }}</span>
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
        <div class="empty-state">{{ __('No visible reviews in this period yet.') }}</div>
    @else
        <div class="stack">
            @foreach($topReviewers as $index => $member)
                @php
                    $position = $index + 1;
                    $medal = [1 => ['gold', '🥇 '.__('Gold')], 2 => ['silver', '🥈 '.__('Silver')], 3 => ['bronze', '🥉 '.__('Bronze')]][$position] ?? null;
                    $isFollowing = in_array((int) $member->id, $followingIds, true);
                @endphp
                <article class="card leaderboard-row {{ $medal[0] ?? '' }}">
                    <span class="leaderboard-position">#{{ $position }} @if($medal) {{ $medal[1] }} @endif</span>
                    <div class="leaderboard-member">
                        @if($member->avatar_path)
                            <img class="avatar avatar-sm" src="{{ asset('storage/'.$member->avatar_path) }}" alt="">
                        @else
                            <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                        @endif
                        <a href="{{ route('users.show', ['user' => $member->id]) }}">{{ $member->name }}</a>
                    </div>
                    <div class="leaderboard-stats">
                        <strong>{{ trans_choice(':count point|:count points', (int) $member->score) }}</strong><br>
                        <span class="muted">{{ trans_choice(':count review|:count reviews', (int) $member->review_count) }}
                            · {{ trans_choice(':count like|:count likes', (int) $member->likes_count) }}</span>
                    </div>
                    @if((int) $member->id !== auth()->id())
                        <form method="POST" action="{{ $isFollowing ? route('users.unfollow', ['user' => $member->id]) : route('users.follow', ['user' => $member->id]) }}">
                            @csrf
                            @if($isFollowing) @method('DELETE') @endif
                            <button class="btn {{ $isFollowing ? 'btn-secondary' : 'btn-primary' }}" type="submit">{{ $isFollowing ? __('Unfollow') : __('Follow') }}</button>
                        </form>
                    @else
                        <span class="muted">{{ __('You') }}</span>
                    @endif
                </article>
            @endforeach
        </div>

        @if($myRank)
            <p class="card" aria-label="{{ __('Your rank') }}">{{ trans_choice('You: #:position with :count point|You: #:position with :count points', $myRank['score'], ['position' => $myRank['position']]) }}</p>
        @endif
    @endif
@endsection
