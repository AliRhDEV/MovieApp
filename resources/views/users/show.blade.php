@extends('layouts.app')

@section('title', $profileUser->name)
@section('container', 'container-narrow')

@section('content')

    <section class="profile-hero">
        <div class="cover" aria-hidden="true"></div>

        <div class="profile-body">
            @if (! $isRestricted && $profileUser->avatar_path)
                <img
                    class="avatar avatar-xl"
                    src="{{ asset('storage/'.$profileUser->avatar_path) }}"
                    alt="{{ __(':name\'s avatar', ['name' => $profileUser->name]) }}"
                >
            @else
                <div class="avatar avatar-xl" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($profileUser->name, 0, 1)) }}
                </div>
            @endif

            <div class="profile-info">
                <h1>{{ $profileUser->name }}</h1>

                @unless($isRestricted)
                    @if($profileUser->bio)
                        <p class="bio">{{ $profileUser->bio }}</p>
                    @endif

                    <div class="counts">
                        <a href="{{ route('users.followers', ['user' => $profileUser->id]) }}"><strong>{{ $followersCount }}</strong> {{ trans_choice('follower|followers', $followersCount) }}</a>
                        <a href="{{ route('users.following', ['user' => $profileUser->id]) }}"><strong>{{ $followingCount }}</strong> {{ __('following') }}</a>
                    </div>
                @endunless
            </div>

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
    </section>

    @if($isOwner)
        <p class="alert alert-info">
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
        @include('users.partials.badges', ['badges' => $badges, 'profileUser' => $profileUser])

        @if($tasteMatch !== null)
            @include('users.partials.taste-match', ['match' => $tasteMatch])
        @endif

        @if($heatmap !== null)
            @include('users.partials.heatmap', ['heatmap' => $heatmap])
        @endif

        <div class="section-title"><h2>{{ __('Recent reviews') }}</h2></div>
        <div class="stack">
            @forelse($reviews as $review)
                <article class="card">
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
                </article>
            @empty
                <p class="empty-state">{{ __('No reviews yet.') }}</p>
            @endforelse
        </div>

        <div class="section-title"><h2>{{ __('Public lists') }}</h2></div>
        <div class="grid-cards">
            @forelse($lists as $list)
                <article class="card card-link">
                    <h3 class="card-title"><a href="{{ route('lists.show', $list) }}">{{ $list->title }}</a></h3>
                    <p class="meta">{{ trans_choice(':count movie|:count movies', $list->movies_count) }}</p>
                    @if($list->description)
                        <p class="muted" style="margin:0;">{{ $list->description }}</p>
                    @endif
                </article>
            @empty
                <p class="empty-state" style="grid-column:1/-1;">{{ __('No public lists yet.') }}</p>
            @endforelse
        </div>
    @endif
@endsection
