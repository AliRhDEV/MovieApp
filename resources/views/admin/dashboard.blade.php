@extends('layouts.admin')

@section('title', __('Admin dashboard'))

@section('content')
    <header class="page-header">
        <div>
            <h1>{{ __('Admin dashboard') }}</h1>
            <p class="page-subtitle">
                {{ __('Welcome, :name.', ['name' => auth()->user()->name]) }}
                {{ __('You are signed in as an administrator.') }}
            </p>
        </div>
        <a class="btn btn-secondary" href="{{ route('movies.index') }}">
            @include('partials.icon', ['name' => 'film']) {{ __('Browse movies') }}
        </a>
    </header>

    <div class="stats-grid admin-kpis">
        @foreach ([
            'users' => [__('Total users'), 'users', ''],
            'blocked_users' => [__('Blocked users'), 'lock', 'is-alert'],
            'reviews' => [__('Total reviews'), 'star', ''],
            'hidden_reviews' => [__('Hidden reviews'), 'eye-off', 'is-alert'],
            'lists' => [__('Total lists'), 'list', ''],
            'movies' => [__('Total movies'), 'film', ''],
            'open_discussion_rooms' => [__('Open discussion rooms'), 'message', ''],
            'hidden_discussion_messages' => [__('Hidden discussion messages'), 'eye-off', 'is-alert'],
        ] as $key => [$label, $statIcon, $statTone])
            <section class="stat-card{{ $statTone !== '' ? ' '.$statTone : '' }}" aria-label="{{ $label }}">
                <span class="stat-icon" aria-hidden="true">@include('partials.icon', ['name' => $statIcon])</span>
                <h2>{{ $label }}</h2>
                <p>{{ number_format($stats[$key]) }}</p>
            </section>
        @endforeach
    </div>

    <p class="muted text-sm admin-note">
        {{ __('Rankings use visible user reviews only.') }}
        {{ __('Movies without visible reviews are excluded.') }}
    </p>

    <div class="rankings-grid">
        @foreach ([
            ['title' => __('Top 5 rated movies'), 'movies' => $topRatedMovies],
            ['title' => __('Top 5 most reviewed movies'), 'movies' => $mostReviewedMovies],
        ] as $ranking)
            <section class="ranking-panel">
                <h2>{{ $ranking['title'] }}</h2>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Movie') }}</th>
                                <th scope="col">{{ __('Average rating') }}</th>
                                <th scope="col">{{ __('Reviews') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ranking['movies'] as $movie)
                                <tr>
                                    <td>
                                        <span class="rank-num">{{ $loop->iteration }}</span>
                                        @if ($movie->tmdb_id)
                                            <a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">
                                                {{ $movie->title }}
                                            </a>
                                        @else
                                            {{ $movie->title }}
                                        @endif
                                    </td>
                                    <td>
                                        <span class="stars" aria-hidden="true">★</span>
                                        {{ number_format((float) $movie->visible_reviews_avg_rating, 2) }}
                                    </td>
                                    <td>{{ $movie->visible_reviews_count }}</td>
                                </tr>
                            @empty
                                <tr class="empty-row">
                                    <td colspan="3">
                                        {{ __('No movies with visible reviews yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endsection
