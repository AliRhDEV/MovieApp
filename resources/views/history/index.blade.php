<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Watch History | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 1100px; margin: auto; padding: 32px 20px; }
        h1 { margin: 0 0 8px; }
        .subtitle { color: #9ca3af; margin: 0 0 24px; }
        .message { background: #1f2937; padding: 16px; border-radius: 8px; margin-bottom: 20px; }
        .list { display: grid; gap: 16px; }
        .item { display: flex; gap: 16px; background: #1f2937; border-radius: 12px; padding: 16px; }
        .poster { width: 72px; flex: none; border-radius: 8px; }
        .no-poster { width: 72px; height: 108px; flex: none; display: grid; place-items: center; background: #374151; border-radius: 8px; color: #9ca3af; font-size: 12px; text-align: center; }
        .info { flex: 1; min-width: 0; }
        .info h2 { margin: 0 0 6px; font-size: 20px; }
        .info h2 a { color: #f9fafb; text-decoration: none; }
        .info h2 a:hover { text-decoration: underline; }
        .meta { color: #9ca3af; margin: 0 0 4px; font-size: 14px; }
        footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    <h1>Watch History</h1>
    <p class="subtitle">Every time you marked a movie as watched, newest first.</p>

    @if($entries->isEmpty())
        <p class="message">
            You have not watched anything yet. Add movies to your
            <a href="{{ route('watchlist.index') }}" style="color:#fca5a5;">watchlist</a>
            and mark them as watched.
        </p>
    @else
        <div class="list">
            @foreach($entries as $entry)
                @php($movie = $entry->movie)
                <article class="item">
                    @if($movie->poster_path)
                        <img class="poster" loading="lazy"
                             src="https://image.tmdb.org/t/p/w185{{ $movie->poster_path }}"
                             alt="Poster for {{ $movie->title }}">
                    @else
                        <div class="no-poster">No poster</div>
                    @endif

                    <div class="info">
                        <h2><a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">{{ $movie->title }}</a></h2>
                        <p class="meta">
                            {{ $movie->release_date?->format('Y') ?? 'Release date unknown' }}
                            &middot;
                            {{ $movie->runtime ? $movie->runtime.' min' : 'Runtime unknown' }}
                        </p>
                        <p class="meta">
                            Watched on {{ $entry->watched_at->format('j M Y, H:i') }}
                            ({{ $entry->watched_at->diffForHumans() }})
                        </p>
                    </div>
                </article>
            @endforeach
        </div>

        @include('partials.simple-pager', ['paginator' => $entries])
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
