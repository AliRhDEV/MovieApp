@extends('layouts.admin')

@section('title', 'Admin dashboard')

@push('styles')
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            margin: 24px 0;
        }

        .stat-card {
            padding: 20px;
            background: #1f2937;
            border: 1px solid #374151;
            border-radius: 8px;
        }

        .stat-card h2 {
            margin: 0;
            color: #d1d5db;
            font-size: 16px;
            font-weight: normal;
        }

        .stat-card p {
            margin: 12px 0 0;
            color: white;
            font-size: 32px;
            font-weight: bold;
        }

        .rankings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 380px), 1fr));
            gap: 24px;
            margin-top: 32px;
        }

        .ranking-panel {
            min-width: 0;
            padding: 20px;
            background: #1f2937;
            border: 1px solid #374151;
            border-radius: 8px;
        }

        .ranking-panel h2 {
            margin-top: 0;
        }

        .ranking-table-wrapper {
            overflow-x: auto;
        }

        .ranking-table {
            width: 100%;
            border-collapse: collapse;
        }

        .ranking-table th,
        .ranking-table td {
            padding: 12px 8px;
            border-bottom: 1px solid #374151;
            text-align: left;
        }

        .ranking-table a {
            color: #fca5a5;
        }
    </style>
@endpush

@section('content')
    <h1>Admin dashboard</h1>

    <p>
        Welcome, {{ auth()->user()->name }}.
        You are signed in as an administrator.
    </p>

    <p>
        Use the Movies link to search and discover movies.
    </p>

    <div class="stats-grid">
        @foreach ([
            'users' => 'Total users',
            'blocked_users' => 'Blocked users',
            'reviews' => 'Total reviews',
            'hidden_reviews' => 'Hidden reviews',
            'lists' => 'Total lists',
            'movies' => 'Total movies',
        ] as $key => $label)
            <section class="stat-card" aria-label="{{ $label }}">
                <h2>{{ $label }}</h2>
                <p>{{ number_format($stats[$key]) }}</p>
            </section>
        @endforeach
    </div>

    <p>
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

                <div class="ranking-table-wrapper">
                    <table class="ranking-table">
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
                                        @if ($movie->tmdb_id)
                                            <a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">
                                                {{ $movie->title }}
                                            </a>
                                        @else
                                            {{ $movie->title }}
                                        @endif
                                    </td>
                                    <td>
                                        {{ number_format((float) $movie->visible_reviews_avg_rating, 2) }}
                                    </td>
                                    <td>{{ $movie->visible_reviews_count }}</td>
                                </tr>
                            @empty
                                <tr>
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