@extends('layouts.app')

@section('title', $profileUser->name)
@section('container', 'container-social')

@section('content')

    @php
        // Cover artwork: posters of the movies this member reviewed, when TMDB artwork exists (else a token gradient).
        $coverPosters = $reviews->pluck('movie')->filter(fn ($movie) => $movie?->poster_path)->unique('id')->take(6);
    @endphp

    <section class="profile-hero profile-cinema">
        <div class="cover {{ $coverPosters->count() >= 3 ? 'has-posters' : '' }}" aria-hidden="true">
            @if($coverPosters->count() >= 3)
                <div class="profile-cover-posters">
                    @foreach($coverPosters as $coverMovie)
                        <img src="https://image.tmdb.org/t/p/w342{{ $coverMovie->poster_path }}" alt="" loading="lazy">
                    @endforeach
                </div>
            @endif
        </div>

        <div class="profile-body">
            @if (! $isRestricted && $profileUser->avatar_path)
                <img
                    class="avatar avatar-xl profile-avatar"
                    src="{{ asset('storage/'.$profileUser->avatar_path) }}"
                    alt="{{ __(':name\'s avatar', ['name' => $profileUser->name]) }}"
                >
            @else
                <div class="avatar avatar-xl profile-avatar" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($profileUser->name, 0, 1)) }}
                </div>
            @endif

            <div class="profile-info">
                <h1>{{ $profileUser->name }}</h1>

                @unless($isRestricted)
                    @if($profileUser->bio)
                        <p class="bio">{{ $profileUser->bio }}</p>
                    @endif
                @endunless
            </div>

            <div class="profile-actions">
                @if($isOwner)
                    <a class="btn btn-secondary" href="{{ route('profile.edit') }}">
                        @include('partials.icon', ['name' => 'edit']) {{ __('Edit my profile') }}
                    </a>
                @else
                    <form class="follow-form" method="POST"
                          action="{{ $isFollowing ? route('users.unfollow', ['user' => $profileUser->id]) : route('users.follow', ['user' => $profileUser->id]) }}">
                        @csrf
                        @if($isFollowing)
                            @method('DELETE')
                        @endif
                        <button type="submit" class="btn {{ $isFollowing ? 'btn-secondary' : 'btn-primary' }}">
                            @include('partials.icon', ['name' => $isFollowing ? 'check' : 'plus'])
                            {{ $isFollowing ? __('Unfollow') : __('Follow') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    @unless($isRestricted)
        {{-- Counts as KPI tiles: the number first in the markup, the label shown above it by CSS. --}}
        <div class="counts s-kpis profile-kpis">
            <a class="s-kpi s-kpi-link" href="{{ route('users.followers', ['user' => $profileUser->id]) }}"><strong class="s-kpi-value">{{ $followersCount }}</strong> <span class="s-kpi-label">{{ trans_choice('follower|followers', $followersCount) }}</span></a>
            <a class="s-kpi s-kpi-link" href="{{ route('users.following', ['user' => $profileUser->id]) }}"><strong class="s-kpi-value">{{ $followingCount }}</strong> <span class="s-kpi-label">{{ __('following') }}</span></a>
            @if($showActivity)
                <a class="s-kpi s-kpi-link" href="{{ route('users.badges', ['user' => $profileUser->id]) }}"><strong class="s-kpi-value">{{ $badges->count() }}</strong> <span class="s-kpi-label">{{ __('Badges') }}</span></a>
            @endif
            @if($heatmap !== null)
                <a class="s-kpi s-kpi-link" href="#heatmap-heading"><strong class="s-kpi-value">{{ $heatmap['total'] }}</strong> <span class="s-kpi-label">{{ __('Activity') }}</span></a>
            @endif
        </div>

        @include('users.partials.profile-tabs', ['profileUser' => $profileUser, 'current' => 'profile', 'navLabel' => $profileUser->name])
    @endunless

    @if($isOwner)
        <p class="alert alert-info profile-owner-note">
            @include('partials.icon', ['name' => 'info'])
            {{ __('This is how other members see your profile.') }}
        </p>
    @endif

    @if($isRestricted)
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'lock'])</span>
            <p>{{ __('This profile is private.') }}</p>
        </div>
    @elseif(! $showActivity)
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'eye-off'])</span>
            <p>{{ __('This member keeps their activity private.') }}</p>
        </div>
    @else
        @if($heatmap !== null)
            @include('users.partials.heatmap', ['heatmap' => $heatmap])
        @endif

        <div class="profile-grid">
            <div class="profile-main">
                <section aria-labelledby="profile-reviews">
                    <div class="section-title"><h2 id="profile-reviews">{{ __('Recent reviews') }}</h2></div>
                    <div class="stack profile-reviews">
                        @forelse($reviews as $review)
                            <article class="card review-row">
                                <a class="review-row-poster" href="{{ route('movies.show', ['id' => $review->movie->tmdb_id]) }}" tabindex="-1" aria-hidden="true">
                                    @include('users.partials.poster', ['movie' => $review->movie])
                                </a>
                                <div class="review-row-body">
                                    <h3 class="card-title"><a href="{{ route('movies.show', ['id' => $review->movie->tmdb_id]) }}">{{ $review->movie->title }}</a></h3>
                                    <p class="meta">
                                        <span class="stars" aria-hidden="true">{{ str_repeat('★', (int) $review->rating) }}<span class="off">{{ str_repeat('★', max(0, 5 - (int) $review->rating)) }}</span></span>
                                        <span>{{ __('Rating: :value', ['value' => $review->rating]) }}</span>
                                        <span class="dot"></span>
                                        <span>{{ $review->created_at->diffForHumans() }}</span>
                                        <span class="dot"></span>
                                        <span>{{ __(':count helpful', ['count' => $review->likes_count]) }}</span>
                                        <a href="{{ route('comments.index', $review) }}">{{ __('Comments: :count', ['count' => $review->comments_count]) }}</a>
                                    </p>
                                    <x-review-body :review="$review" :limit="300" />
                                </div>
                            </article>
                        @empty
                            <p class="empty-state">{{ __('No reviews yet.') }}</p>
                        @endforelse
                    </div>
                </section>

                <section aria-labelledby="profile-lists">
                    <div class="section-title"><h2 id="profile-lists">{{ __('Public lists') }}</h2></div>
                    <div class="grid-cards list-grid">
                        @forelse($lists as $list)
                            @include('lists.partials.list-card', ['list' => $list, 'headingTag' => 'h3'])
                        @empty
                            <p class="empty-state" style="grid-column:1/-1;">{{ __('No public lists yet.') }}</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="profile-aside">
                @if($tasteMatch !== null)
                    @include('users.partials.taste-match', ['match' => $tasteMatch])
                @endif

                @include('users.partials.badges', ['badges' => $badges, 'profileUser' => $profileUser])
            </aside>
        </div>
    @endif
@endsection
