@extends('layouts.app')

@section('title', 'Movies')

@section('content')
    @include('movies.partials.preferences-banner')

    {{-- One form: a title, filters, or both. Without a title, the filters use TMDB discover. --}}
    <form method="GET" action="{{ route('movies.index') }}" role="search" aria-label="Search and filter movies">
        <section class="discover-hero">
            <span class="eyebrow">@include('partials.icon', ['name' => 'film']) Movie Search</span>
            <h1>Find your next favourite film</h1>
            <p class="page-subtitle">Search by title, add filters to narrow the results, or use the filters alone to discover movies.</p>

            <div class="search-bar search-bar-lg">
                @include('partials.icon', ['name' => 'search', 'class' => 'search-icon'])
                <input type="text" name="query" value="{{ $query }}"
                       placeholder="Search for a movie title..." maxlength="100"
                       aria-label="Movie title">
                <button class="btn btn-primary btn-lg" type="submit">Search</button>
            </div>
        </section>

        <details class="filter-panel" @if($filtersOpen) open @endif>
            <summary>
                <div>
                    <h2>Filters</h2>
                    <p>Combine with a title search, or use them on their own to discover movies.</p>
                </div>
                @include('partials.icon', ['name' => 'chevron-down', 'class' => 'chevron'])
            </summary>

            <div class="form-grid">
                <div>
                    <label for="genre">Genre</label>
                    <select name="genre" id="genre">
                        <option value="">All genres</option>
                        @foreach(collect($genres)->sort() as $id => $label)
                            <option value="{{ $id }}" @selected((string) $filters['genre'] === (string) $id)>{{ $label }}</option>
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
                        <option value="">Any rating</option>
                        @foreach($ratings as $value)
                            <option value="{{ $value }}" @selected((string) $filters['rating'] === (string) $value)>{{ $value }}+</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="language">Original language</label>
                    <select name="language" id="language">
                        <option value="">All languages</option>
                        @foreach($languages as $code => $label)
                            <option value="{{ $code }}" @selected($filters['language'] === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort">Sort by</label>
                    <select name="sort" id="sort">
                        <option value="" @selected($filters['sort'] === '')>Default (best match / most popular)</option>
                        @foreach($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">
                    @include('partials.icon', ['name' => 'sliders'])
                    Apply
                </button>
                @if($searched)
                    <a class="btn btn-secondary" href="{{ route('movies.index') }}">Clear all</a>
                @endif
            </div>
        </details>
    </form>
        @include('movies.partials.watchlist-flash')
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
                @if($filteredLocally && $page < $totalPages)
                    <p><a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">Check the next page of matching titles &rarr;</a></p>
                @endif
            </div>
        @else
            <div class="results-header">
                @if($browsing)
                    <h2>Popular right now</h2>
                    <span class="muted">Search for a title or use the filters to find something specific.</span>
                @elseif($mode === 'search')
                    <h2>Search results for &ldquo;{{ $query }}&rdquo;</h2>
                    <span class="muted">
                        @if($filteredLocally)
                            Filters applied to the matching titles on this page
                        @else
                            {{ number_format($totalResults) }} {{ \Illuminate\Support\Str::plural('movie', $totalResults) }} found
                        @endif
                        &middot; <a href="{{ route('movies.index') }}">Clear</a>
                    </span>
                @else
                    <h2>Filtered movies</h2>
                    <span class="muted">
                        {{ number_format($totalResults) }} {{ \Illuminate\Support\Str::plural('movie', $totalResults) }} found
                        &middot; <a href="{{ route('movies.index') }}">Clear</a>
                    </span>
                @endif
            </div>

            <div class="movie-grid">
                @foreach($movies as $movie)
                    @include('movies.partials.movie-card', ['movie' => $movie])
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
