
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $movie['title'] ?? 'Movie Details' }} | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 1100px; margin: auto; padding: 32px 20px; }
        .back { color: #fca5a5; text-decoration: none; }
        .back:hover { text-decoration: underline; }
        .movie-layout { display: flex; align-items: flex-start; flex-wrap: wrap; gap: 36px; margin-top: 30px; }
        .poster { width: min(320px, 100%); border-radius: 12px; }
        .no-poster { width: 300px; max-width: 100%; min-height: 400px; display: grid; place-items: center; background: #374151; border-radius: 12px; }
        .information { flex: 1; min-width: 250px; line-height: 1.55; }
        .information h1 { font-size: 32px; margin: 0 0 15px; }
        .information h2 { margin-top: 25px; }
        .information p, .cast li { color: #d1d5db; }
        .error { background: #1f2937; color: #fecaca; padding: 20px; border-radius: 8px; margin-top: 25px; }
        .cast { padding-left: 20px; }
        .cast li { margin-bottom: 7px; }
        footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')
    <a class="back" href="{{ route('movies.index') }}">&larr; Back to movies</a>

    @if($error)
        <div class="error">{{ $error }}</div>
    @elseif($movie)
        <div class="movie-layout">
            <div>
                @if(!empty($movie['poster_path']))
                    <img class="poster"
                         src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                         alt="Poster for {{ $movie['title'] ?? 'movie' }}">
                @else
                    <div class="no-poster">No poster available</div>
                @endif
            </div>

            <div class="information">
                <h1>{{ $movie['title'] ?? 'Untitled' }}</h1>
                <p><strong>Release date:</strong> {{ ($movie['release_date'] ?? '') ?: 'Unknown' }}</p>
                <p><strong>Rating:</strong> {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}/10</p>
                <p><strong>Genres:</strong> {{ collect($movie['genres'] ?? [])->pluck('name')->implode(', ') ?: 'Unknown' }}</p>
                <p><strong>Original language:</strong> {{ strtoupper($movie['original_language'] ?? 'Unknown') }}</p>

                <h2>Overview</h2>
                <p>{{ ($movie['overview'] ?? '') ?: 'No overview available.' }}</p>

                <h2>Cast</h2>
                <ul class="cast">
                    @forelse(array_slice($movie['credits']['cast'] ?? [], 0, 12) as $actor)
                        <li>
                            {{ $actor['name'] ?? 'Unknown actor' }}
                            @if(!empty($actor['character']))
                                as {{ $actor['character'] }}
                            @endif
                        </li>
                    @empty
                        <li>No cast information available.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
