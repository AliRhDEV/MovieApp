<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Watchlist | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 1100px; margin: auto; padding: 32px 20px; }
        h1 { margin: 0 0 8px; }
        .subtitle { color: #9ca3af; margin: 0 0 24px; }
        .message { background: #1f2937; padding: 16px; border-radius: 8px; margin-bottom: 20px; }
        .message.success { color: #bbf7d0; }
        .list { display: grid; gap: 16px; }
        .item { display: flex; gap: 16px; background: #1f2937; border-radius: 12px; padding: 16px; }
        .poster { width: 92px; flex: none; border-radius: 8px; }
        .no-poster { width: 92px; height: 138px; flex: none; display: grid; place-items: center; background: #374151; border-radius: 8px; color: #9ca3af; font-size: 12px; text-align: center; }
        .info { flex: 1; min-width: 0; }
        .info h2 { margin: 0 0 6px; font-size: 20px; }
        .info h2 a { color: #f9fafb; text-decoration: none; }
        .info h2 a:hover { text-decoration: underline; }
        .meta { color: #9ca3af; margin: 0 0 4px; font-size: 14px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        .actions form { margin: 0; }
        button { padding: 9px 14px; border: 0; border-radius: 6px; color: white; cursor: pointer; font-size: 14px; }
        .watched { background: #16a34a; }
        .remove { background: #4b5563; }
        footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    <h1>My Watchlist</h1>
    <p class="subtitle">Movies you want to watch. Mark one as watched to move it to your history.</p>

    @if(session('status'))
        <p class="message success" role="status">{{ session('status') }}</p>
    @endif

    @if($items->isEmpty())
        <p class="message">
            Your watchlist is empty. <a href="{{ route('movies.index') }}" style="color:#fca5a5;">Browse movies</a>
            to find something to watch.
        </p>
    @else
        <div class="list">
            @foreach($items as $item)
                @php($movie = $item->movie)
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
                        <p class="meta">Added {{ $item->created_at->diffForHumans() }}</p>

                        <div class="actions">
                            <form method="POST" action="{{ route('watchlist.watched', ['item' => $item->id]) }}">
                                @csrf
                                <button type="submit" class="watched">Mark as watched</button>
                            </form>
                            <form method="POST" action="{{ route('watchlist.destroy', ['item' => $item->id]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="remove">Remove</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @include('partials.simple-pager', ['paginator' => $items])
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>