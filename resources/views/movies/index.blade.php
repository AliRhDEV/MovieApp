@extends('layouts.app')

@section('title', 'Movies')

@section('content')
    <section class="discover-hero">
        <span class="eyebrow">@include('partials.icon', ['name' => 'film']) Movie Search</span>
        <h1>Find your next favourite film</h1>
        <p class="page-subtitle">Search millions of titles, or narrow things down with the discovery filters below.</p>

        <!-- Search titles. Keep separate from movie discovery filters. -->
        <form method="GET" action="{{ route('movies.index') }}" class="search-bar search-bar-lg" role="search">
            <input type="hidden" name="mode" value="search">
            @include('partials.icon', ['name' => 'search', 'class' => 'search-icon'])
            <input type="text" name="query" value="{{ $query }}"
                   placeholder="Search for a movie title..." maxlength="100"
                   aria-label="Movie title">
            <button class="btn btn-primary btn-lg" type="submit">Search</button>
        </form>
    </section>

    <!-- Discover movies by combining filters. -->
    <details class="filter-panel" @if(($mode ?? '') !== 'search') open @endif>
        <summary>
            <div>
                <h2>Discover Movies</h2>
                <p>Choose any combination of filters, then click Apply Filters.</p>
            </div>
            @include('partials.icon', ['name' => 'chevron-down', 'class' => 'chevron'])
        </summary>

        <form method="GET" action="{{ route('movies.index') }}">
            <input type="hidden" name="mode" value="discover">
            <div class="form-grid">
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
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">
                    @include('partials.icon', ['name' => 'sliders'])
                    Apply Filters
                </button>
            </div>
        </form>
    </details>

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <div>
                @foreach($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        </div>
    @endif

    @if($error)
        <p class="alert alert-error">{{ $error }}</p>
    @else
        @if(count($movies) === 0)
            <div class="empty-state">
                <span class="empty-icon">@include('partials.icon', ['name' => 'search'])</span>
                <p>No movies found. Try different search terms or filters.</p>
            </div>
        @else
            <div class="results-header">
                @if($browsing)
                    <h2>Popular right now</h2>
                    <span class="muted">Search for a title or use the filters to find something specific.</span>
                @else
                    <h2>{{ $mode === 'discover' ? 'Filtered movies' : 'Search results' }}</h2>
                    <span class="muted">
                        {{ number_format($totalResults) }} {{ \Illuminate\Support\Str::plural('movie', $totalResults) }} found
                        &middot; <a href="{{ route('movies.index') }}">Clear</a>
                    </span>
                @endif
            </div>

            <div class="movie-grid">
                @foreach($movies as $movie)
                    @php($detailsUrl = route('movies.show', ['id' => $movie['id']]))
                    <article class="movie-card">
                        <a class="poster-wrap" href="{{ $detailsUrl }}" tabindex="-1" aria-hidden="true">
                            @if(!empty($movie['poster_path']))
                                <img loading="lazy"
                                     src="https://image.tmdb.org/t/p/w342{{ $movie['poster_path'] }}"
                                     alt="Poster for {{ $movie['title'] ?? 'movie' }}">
                            @else
                                <div class="poster-fallback">
                                    @include('partials.icon', ['name' => 'image'])
                                    No poster available
                                </div>
                            @endif
                            <span class="rating-pill">
                                @include('partials.icon', ['name' => 'star'])
                                {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}
                            </span>
                            <span class="overlay">
                                <span class="overlay-text">{{ \Illuminate\Support\Str::limit($movie['overview'] ?? 'No overview available.', 140) }}</span>
                            </span>
                        </a>
                        <div class="card-body">
                            <h3><a href="{{ $detailsUrl }}">{{ $movie['title'] ?? 'Untitled' }}</a></h3>
                            <p class="card-meta">
                                <span>{{ ($movie['release_date'] ?? '') ?: 'Unknown' }}</span>
                                <span>Rating: {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}/10</span>
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Pagination keeps the current search or filters in the link. --}}
            @if($totalPages > 1)
                <nav class="pager" aria-label="Pages">
                    @if($page > 1)
                        <a href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}" rel="prev">&larr; Previous</a>
                    @else
                        <span class="disabled">&larr; Previous</span>
                    @endif

                    <span class="page-status">Page {{ $page }} of {{ $totalPages }}</span>

                    @if($page < $totalPages)
                        <a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}" rel="next">Next &rarr;</a>
                    @else
                        <span class="disabled">Next &rarr;</span>
                    @endif
                </nav>
            @endif
        @endif
    @endif
@endsection
