<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $list->title }} | MovieApplication</title>
    @include('lists.partials.styles')
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    @can('update', $list)
        <a class="back" href="{{ route('lists.index') }}">&larr; Back to my lists</a>
    @endcan

    @if(session('status'))
        <div class="message success">{{ session('status') }}</div>
    @endif

    <div class="header-row">
        <div>
            <h1>
                {{ $list->title }}
                <span class="badge {{ $list->is_public ? 'public' : 'private' }}">{{ $list->is_public ? 'Public' : 'Private' }}</span>
            </h1>
            <p class="meta">
                By <a href="{{ route('users.show', $list->user) }}" style="color:#fca5a5;">{{ $list->user->name }}</a>
                &middot; {{ $movies->total() }} {{ \Illuminate\Support\Str::plural('movie', $movies->total()) }}
            </p>
            @if($list->description)
                <p>{{ $list->description }}</p>
            @endif
        </div>

        @can('update', $list)
            <div class="actions">
                <a class="button secondary" href="{{ route('lists.edit', $list) }}">Edit</a>
                <form method="POST" action="{{ route('lists.destroy', $list) }}"
                      onsubmit="return confirm('Delete this list? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button class="button" type="submit">Delete</button>
                </form>
            </div>
        @endcan
    </div>

    @if($movies->isEmpty())
        <div class="message">
            This list has no movies yet.
            @can('update', $list)
                Open any movie's details page to add it here.
            @endcan
        </div>
    @else
        <div class="movies">
            @foreach($movies as $movie)
                <article class="movie">
                    @if($movie->poster_path)
                        <img class="poster" loading="lazy"
                             src="https://image.tmdb.org/t/p/w185{{ $movie->poster_path }}"
                             alt="Poster for {{ $movie->title }}">
                    @else
                        <div class="no-poster">No poster</div>
                    @endif
                    <div class="info">
                        <h3><a href="{{ route('movies.show', ['id' => $movie->tmdb_id]) }}">{{ $movie->title }}</a></h3>
                        <p class="meta">{{ $movie->release_date ? \Illuminate\Support\Carbon::parse($movie->release_date)->format('Y') : 'Year not available' }}</p>
                    </div>
                    @can('update', $list)
                        <form method="POST" action="{{ route('lists.movies.destroy', [$list, $movie]) }}"
                              onsubmit="return confirm('Remove this movie from the list?');">
                            @csrf
                            @method('DELETE')
                            <button class="button secondary" type="submit">Remove</button>
                        </form>
                    @endcan
                </article>
            @endforeach
        </div>

        {{ $movies->links() }}
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
