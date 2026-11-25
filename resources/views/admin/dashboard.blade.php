@extends('layouts.admin')

@section('title', 'Admin dashboard')

@section('content')
    <header class="page-header">
        <div>
            <h1>Admin dashboard</h1>
            <p class="page-subtitle">
                Welcome, {{ auth()->user()->name }}.
                You are signed in as an administrator.
            </p>
        </div>
        <a class="btn btn-secondary" href="{{ route('movies.index') }}">
            @include('partials.icon', ['name' => 'film']) Browse movies
        </a>
    </header>

    <div class="stats-grid">
        @foreach ([
            'users' => 'Total users',
            'blocked_users' => 'Blocked users',
            'reviews' => 'Total reviews',
            'hidden_reviews' => 'Hidden reviews',
            'lists' => 'Total lists',
            'movies' => 'Total movies',
            'open_discussion_rooms' => 'Open discussion rooms',
            'hidden_discussion_messages' => 'Hidden discussion messages',
        ] as $key => $label)
            <section class="stat-card" aria-label="{{ $label }}">
                <h2>{{ $label }}</h2>
                <p>{{ number_format($stats[$key]) }}</p>
            </section>
        @endforeach
    </div>

    <p class="muted text-sm">
        Rankings use visible user reviews only.
        Movies without visible reviews are excluded.
    </p>

    <div class="rankings-grid">
        @foreach ([
            ['title' => 'Top 5 rated movies', 'movies' => $topRatedMovies],
            ['title' => 'Top 5 most reviewed movies', 'movies' => $mostReviewedMovies],
        ] as $ranking)
            <section class="ranking-panel">
                <h2>{{ $ranking['title'] }}</h2>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Movie</th>
                                <th scope="col">Average rating</th>
                                <th scope="col">Reviews</th>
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
                                        No movies with visible reviews yet.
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
