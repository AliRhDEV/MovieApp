<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upcoming Movies | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 1200px; margin: auto; padding: 32px 20px; }
        h1 { text-align: center; margin: 12px 0 8px; }
        .subtitle { text-align: center; color: #cbd5e1; margin: 0 0 30px; }
        .message { padding: 18px; text-align: center; background: #1f2937; border-radius: 8px; }
        .error { color: #fecaca; }
        .movie-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 20px; }
        .movie-card { padding: 14px; border-radius: 10px; background: #1f2937; }
        .poster { width: 100%; aspect-ratio: 2 / 3; object-fit: cover; border-radius: 7px; background: #374151; }
        .no-poster { display: grid; place-items: center; color: #d1d5db; }
        .movie-card h3 { margin: 13px 0 8px; }
        .movie-card p { color: #d1d5db; font-size: 14px; line-height: 1.45; }
        .release { display: inline-block; background: #dc2626; color: #fff; font-size: 13px; font-weight: bold; padding: 4px 9px; border-radius: 999px; }
        .countdown { color: #9ca3af; font-size: 13px; margin-left: 6px; }
        .details-link { display: inline-block; margin: 6px 0; color: #fca5a5; font-weight: bold; }
        .details-link:hover { color: #fff; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 14px; margin-top: 30px; }
        .pagination a, .pagination span.disabled { padding: 9px 16px; border-radius: 6px; background: #1f2937; color: #f9fafb; text-decoration: none; }
        .pagination a:hover { background: #dc2626; }
        .pagination span.disabled { color: #6b7280; }
        .muted { color: #cbd5e1; }
        footer { text-align: center; color: #9ca3af; font-size: 12px; margin-top: 40px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')
    <h1>Upcoming Movies</h1>
    <p class="subtitle">The most anticipated movies coming soon.</p>

    @if($errors->any())
        <div class="message error">
            @foreach($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif

    @if($error)
        <p class="message error">{{ $error }}</p>
    @elseif(count($movies) === 0)
        <p class="message">No upcoming movies found. Please check back later.</p>
    @else
        <div class="movie-grid">
            @foreach($movies as $movie)
                @php
                    $releaseDate = \Illuminate\Support\Carbon::parse($movie['release_date']);
                    $daysLeft = (int) now()->startOfDay()->diffInDays($releaseDate->copy()->startOfDay());
                @endphp
                <article class="movie-card">
                    @if(!empty($movie['poster_path']))
                        <img class="poster" loading="lazy"
                             src="https://image.tmdb.org/t/p/w342{{ $movie['poster_path'] }}"
                             alt="Poster for {{ $movie['title'] ?? 'movie' }}">
                    @else
                        <div class="poster no-poster">No poster available</div>
                    @endif
                    <h3>{{ $movie['title'] ?? 'Untitled' }}</h3>
                    <span class="release">{{ $releaseDate->format('M j, Y') }}</span>
                    <span class="countdown">in {{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }}</span>
                    <br>
                    <a class="details-link" href="{{ route('movies.show', ['id' => $movie['id']]) }}">View details &rarr;</a>
                    <p>{{ \Illuminate\Support\Str::limit(($movie['overview'] ?? '') ?: 'No overview available.', 140) }}</p>
                </article>
            @endforeach
        </div>
    @endif

    @if(!$error && $totalPages > 1)
        <nav class="pagination" aria-label="Pages">
            @if($page > 1)
                <a href="{{ route('movies.upcoming', ['page' => $page - 1]) }}" rel="prev">&larr; Previous</a>
            @else
                <span class="disabled">&larr; Previous</span>
            @endif

            <span class="muted">Page {{ $page }} of {{ $totalPages }}</span>

            @if($page < $totalPages)
                <a href="{{ route('movies.upcoming', ['page' => $page + 1]) }}" rel="next">Next &rarr;</a>
            @else
                <span class="disabled">Next &rarr;</span>
            @endif
        </nav>
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
