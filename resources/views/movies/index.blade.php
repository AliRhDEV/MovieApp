
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Movies | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 1200px; margin: auto; padding: 32px 20px; }
        h1 { text-align: center; margin: 12px 0 30px; }
        h2 { margin-top: 0; }
        .search-form { display: flex; justify-content: center; gap: 10px; margin-bottom: 30px; }
        input, select { padding: 11px; border: 1px solid #9ca3af; border-radius: 6px; background: #fff; color: #111827; }
        .search-form input { width: min(550px, 75%); }
        button { padding: 11px 20px; border: 0; border-radius: 6px; background: #dc2626; color: white; cursor: pointer; font-weight: bold; }
        button:hover { background: #b91c1c; }
        .filter-panel { background: #1f2937; border-radius: 12px; padding: 22px; margin-bottom: 30px; }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; margin-bottom: 18px; }
        .filter-grid label { display: block; font-size: 14px; margin-bottom: 7px; }
        .filter-grid input, .filter-grid select { width: 100%; }
        .muted { color: #cbd5e1; }
        .message { padding: 18px; text-align: center; background: #1f2937; border-radius: 8px; }
        .error { color: #fecaca; }
        .movie-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 20px; }
        .movie-card { padding: 14px; border-radius: 10px; background: #1f2937; }
        .poster { width: 100%; aspect-ratio: 2 / 3; object-fit: cover; border-radius: 7px; background: #374151; }
        .no-poster { display: grid; place-items: center; color: #d1d5db; }
        .movie-card h3 { margin: 13px 0 8px; }
        .movie-card p { color: #d1d5db; font-size: 14px; line-height: 1.45; }
        .details-link { display: inline-block; margin: 6px 0; color: #fca5a5; font-weight: bold; }
        .details-link:hover { color: #fff; }
        .results-header { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 10px; }
        .results-header a { color: #fca5a5; font-size: 14px; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 14px; margin-top: 30px; }
        .pagination a, .pagination span.disabled { padding: 9px 16px; border-radius: 6px; background: #1f2937; color: #f9fafb; text-decoration: none; }
        .pagination a:hover { background: #dc2626; }
        .pagination span.disabled { color: #6b7280; }
        footer { text-align: center; color: #9ca3af; font-size: 12px; margin-top: 40px; }
        @media (max-width: 520px) { .search-form { flex-wrap: wrap; } .search-form input { width: 100%; } }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')
    <h1>Movie Search</h1>

    <!-- Search titles. Keep separate from movie discovery filters. -->
    <form method="GET" action="{{ route('movies.index') }}" class="search-form">
        <input type="hidden" name="mode" value="search">
        <input type="text" name="query" value="{{ $query }}"
               placeholder="Search for a movie title..." maxlength="100"
               aria-label="Movie title">
        <button type="submit">Search</button>
    </form>

    <!-- Discover movies by combining filters. -->
    <section class="filter-panel">
        <h2>Discover Movies</h2>
        <p class="muted">Choose any combination of filters, then click Apply Filters.</p>
        <form method="GET" action="{{ route('movies.index') }}">
            <input type="hidden" name="mode" value="discover">
            <div class="filter-grid">
                <div>
                    <label for="genre">Genre</label>
                    <select name="genre" id="genre">
                        @foreach([
                            '' => 'All genres',
                            '28' => 'Action', '12' => 'Adventure', '16' => 'Animation',
                            '35' => 'Comedy', '80' => 'Crime', '99' => 'Documentary',
                            '18' => 'Drama', '10751' => 'Family', '14' => 'Fantasy',
                            '36' => 'History', '27' => 'Horror', '10402' => 'Music',
                            '9648' => 'Mystery', '10749' => 'Romance', '878' => 'Science Fiction',
                            '53' => 'Thriller', '10752' => 'War', '37' => 'Western',
                            '10770' => 'TV Movie'
                        ] as $id => $label)
                            <option value="{{ $id }}" @selected((string) $filters['genre'] === (string) $id)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="year">Release year</label>
                    <input type="number" id="year" name="year" min="1900" max="2100"
                           placeholder="e.g. 2010" value="{{ $filters['year'] }}">
                </div>
                <div>
                    <label for="rating">Minimum rating</label>
                    <select name="rating" id="rating">
                        @foreach(['' => 'Any rating', '5' => '5+', '6' => '6+', '7' => '7+', '8' => '8+', '9' => '9+'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) $filters['rating'] === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="language">Original language</label>
                    <select name="language" id="language">
                        @foreach(['' => 'All languages', 'en' => 'English', 'fr' => 'French', 'ar' => 'Arabic', 'es' => 'Spanish', 'ja' => 'Japanese', 'ko' => 'Korean', 'hi' => 'Hindi'] as $code => $label)
                            <option value="{{ $code }}" @selected($filters['language'] === $code)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort">Sort by</label>
                    <select name="sort" id="sort">
                        @foreach([
                            'popularity.desc' => 'Most popular',
                            'vote_average.desc' => 'Highest rated',
                            'primary_release_date.desc' => 'Newest first',
                            'primary_release_date.asc' => 'Oldest first'
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit">Apply Filters</button>
        </form>
    </section>

    @if($errors->any())
        <div class="message error">
            @foreach($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif

    @if($error)
        <p class="message error">{{ $error }}</p>
    @elseif($searched)
        @if(count($movies) === 0)
            <p class="message">No movies found. Try different search terms or filters.</p>
        @else
            <div class="results-header">
                <h2>{{ $mode === 'discover' ? 'Filtered movies' : 'Search results' }}</h2>
                <span class="muted">
                    {{ number_format($totalResults) }} {{ \Illuminate\Support\Str::plural('movie', $totalResults) }} found
                    &middot; <a href="{{ route('movies.index') }}">Clear</a>
                </span>
            </div>
            <div class="movie-grid">
                @foreach($movies as $movie)
                    <article class="movie-card">
                        @if(!empty($movie['poster_path']))
                            <img class="poster" loading="lazy"
                                 src="https://image.tmdb.org/t/p/w342{{ $movie['poster_path'] }}"
                                 alt="Poster for {{ $movie['title'] ?? 'movie' }}">
                        @else
                            <div class="poster no-poster">No poster available</div>
                        @endif
                        <h3>{{ $movie['title'] ?? 'Untitled' }}</h3>
                        <a class="details-link" href="{{ route('movies.show', ['id' => $movie['id']]) }}">View details &rarr;</a>
                        <p>Release: {{ ($movie['release_date'] ?? '') ?: 'Unknown' }}</p>
                        <p>Rating: {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}/10</p>
                        <p>{{ \Illuminate\Support\Str::limit($movie['overview'] ?? 'No overview available.', 140) }}</p>
                    </article>
                @endforeach
            </div>

            {{-- Pagination keeps the current search or filters in the link. --}}
            @if($totalPages > 1)
                <nav class="pagination" aria-label="Pages">
                    @if($page > 1)
                        <a href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}" rel="prev">&larr; Previous</a>
                    @else
                        <span class="disabled">&larr; Previous</span>
                    @endif

                    <span class="muted">Page {{ $page }} of {{ $totalPages }}</span>

                    @if($page < $totalPages)
                        <a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}" rel="next">Next &rarr;</a>
                    @else
                        <span class="disabled">Next &rarr;</span>
                    @endif
                </nav>
            @endif
        @endif
    @else
        <p class="message">Search for a title above, or explore movies using the filters.</p>
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
