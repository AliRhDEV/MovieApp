@extends('layouts.app')

@section('title', 'Top reviewers')
@section('container', 'container-narrow')

@push('styles')
<style>
    .leaderboard-row { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
    .leaderboard-position { min-width: 4.5rem; font-weight: 700; }
    .leaderboard-member { display: flex; align-items: center; gap: .75rem; flex: 1 1 12rem; min-width: 0; }
    .leaderboard-member a { overflow-wrap: anywhere; }
    .leaderboard-stats { flex: 1 1 10rem; }
    .leaderboard-row.gold { border: 2px solid #d4a72c; }
    .leaderboard-row.silver { border: 2px solid #aab2bf; }
    .leaderboard-row.bronze { border: 2px solid #b67542; }
</style>
@endpush

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">Community</span>
            <h1>Top reviewers</h1>
            <p class="page-subtitle">2 points for each visible review, plus 1 point for each helpful like it receives.</p>
        </div>
    </header>

    <nav class="tabs" aria-label="Leaderboard period">
        @foreach(['week' => 'This week', 'month' => 'This month', 'all' => 'All time'] as $value => $label)
            <a href="{{ route('leaderboard.index', ['period' => $value]) }}"
               @if($period === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @error('period') <div class="alert alert-error">{{ $message }}</div> @enderror

    @if($topReviewers->isEmpty())
        <div class="empty-state">No visible reviews in this period yet.</div>
    @else
        <div class="stack">
            @foreach($topReviewers as $index => $member)
                @php
                    $position = $index + 1;
                    $medal = [1 => ['gold', '🥇 Gold'], 2 => ['silver', '🥈 Silver'], 3 => ['bronze', '🥉 Bronze']][$position] ?? null;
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
                        <strong>{{ (int) $member->score }} points</strong><br>
                        <span class="muted">{{ (int) $member->review_count }} {{ (int) $member->review_count === 1 ? 'review' : 'reviews' }}
                            · {{ (int) $member->likes_count }} {{ (int) $member->likes_count === 1 ? 'like' : 'likes' }}</span>
                    </div>
                    @if((int) $member->id !== auth()->id())
                        <form method="POST" action="{{ $isFollowing ? route('users.unfollow', ['user' => $member->id]) : route('users.follow', ['user' => $member->id]) }}">
                            @csrf
                            @if($isFollowing) @method('DELETE') @endif
                            <button class="btn {{ $isFollowing ? 'btn-secondary' : 'btn-primary' }}" type="submit">{{ $isFollowing ? 'Unfollow' : 'Follow' }}</button>
                        </form>
                    @else
                        <span class="muted">You</span>
                    @endif
                </article>
            @endforeach
        </div>

        @if($myRank)
            <p class="card" aria-label="Your rank">You: #{{ $myRank['position'] }} with {{ $myRank['score'] }} {{ $myRank['score'] === 1 ? 'point' : 'points' }}</p>
        @endif
    @endif
@endsection
