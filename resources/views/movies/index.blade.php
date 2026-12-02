@extends('layouts.app')

@section('title', __('Movies'))

@php
    // First page of "Popular right now": a billboard for #1, a Top 10 row, then the rest in a row.
    // Search and filter results (and later pages) keep the plain grid.
    $movieList = collect($movies)->values();
    $showcase = $browsing && ! $error && (int) $page === 1 && $movieList->isNotEmpty();
    $topTen = $showcase ? $movieList->take(10) : collect();
    $morePopular = $showcase ? $movieList->slice(10)->values() : collect();
@endphp

@if($showcase)
    @section('body-class', 'has-hero')
    @section('hero')
        @include('movies.partials.billboard', ['movie' => $movieList->first()])
    @endsection
@endif

@section('content')
    @include('movies.partials.preferences-banner')

    {{-- One form: a title, filters, or both. Without a title, the filters use TMDB discover. --}}
    <form method="GET" action="{{ route('movies.index') }}" role="search" aria-label="{{ __('Search and filter movies') }}">
        <section class="discover-hero {{ $showcase ? 'is-compact' : '' }}">
            <div class="discover-intro">
                <span class="eyebrow">@include('partials.icon', ['name' => 'film']) {{ __('Movie Search') }}</span>
                <h1>{{ __('Find your next favourite film') }}</h1>
                <p class="page-subtitle">{{ __('Search by title, add filters to narrow the results, or use the filters alone to discover movies.') }}</p>
            </div>

            <div class="search-bar search-bar-lg">
                @include('partials.icon', ['name' => 'search', 'class' => 'search-icon'])
                <input type="text" name="query" value="{{ $query }}"
                       placeholder="{{ __('Search for a movie title...') }}" maxlength="100"
                       aria-label="{{ __('Movie title') }}">
                <button class="btn btn-primary btn-lg" type="submit">{{ __('Search') }}</button>
            </div>
        </section>

        <details class="filter-panel" @if($filtersOpen) open @endif>
            <summary>
                <div>
                    <h2>{{ __('Filters') }}</h2>
                    <p>{{ __('Combine with a title search, or use them on their own to discover movies.') }}</p>
                </div>
                @include('partials.icon', ['name' => 'chevron-down', 'class' => 'chevron'])
            </summary>

            <div class="form-grid">
                <div>
                    <label for="genre">{{ __('Genre') }}</label>
                    <select name="genre" id="genre">
                        <option value="">{{ __('All genres') }}</option>
                        {{-- Labels come from config/movies.php in English; each one is a key in lang/*.json. --}}
                        @foreach(collect($genres)->map(fn ($label) => __($label))->sort() as $id => $label)
                            <option value="{{ $id }}" @selected((string) $filters['genre'] === (string) $id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="year">{{ __('Release year') }}</label>
                    <input type="number" id="year" name="year" min="1900" max="2100"
                           placeholder="{{ __('e.g. 2010') }}" value="{{ $filters['year'] }}">
                </div>
                <div>
                    <label for="rating">{{ __('Minimum rating') }}</label>
                    <select name="rating" id="rating">
                        <option value="">{{ __('Any rating') }}</option>
                        @foreach($ratings as $value)
                            <option value="{{ $value }}" @selected((string) $filters['rating'] === (string) $value)>{{ $value }}+</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="language">{{ __('Original language') }}</label>
                    <select name="language" id="language">
                        <option value="">{{ __('All languages') }}</option>
                        @foreach($languages as $code => $label)
                            <option value="{{ $code }}" @selected($filters['language'] === $code)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort">{{ __('Sort by') }}</label>
                    <select name="sort" id="sort">
                        <option value="" @selected($filters['sort'] === '')>{{ __('Default (best match / most popular)') }}</option>
                        @foreach($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">
                    @include('partials.icon', ['name' => 'sliders'])
                    {{ __('Apply') }}
                </button>
                @if($searched)
                    <a class="btn btn-secondary" href="{{ route('movies.index') }}">{{ __('Clear all') }}</a>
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
        <p class="alert alert-error" role="alert">{{ $error }}</p>
    @else
        @if(count($movies) === 0)
            <div class="empty-state">
                <span class="empty-icon">@include('partials.icon', ['name' => 'search'])</span>
                <p>{{ __('No movies found. Try different search terms or filters.') }}</p>
                @if($filteredLocally && $page < $totalPages)
                    <p><a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">{{ __('Check the next page of matching titles') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></a></p>
                @endif
            </div>
        @elseif($showcase)
            <section class="movie-row" aria-labelledby="row-popular">
                <div class="row-head">
                    <h2 id="row-popular">{{ __('Popular right now') }}</h2>
                    <span class="top-badge top-badge-inline" aria-hidden="true">{{ __('Top 10') }}</span>
                    <span class="muted text-sm">{{ __('Search for a title or use the filters to find something specific.') }}</span>
                </div>
                <div class="rail-wrap" data-rail>
                    <button class="rail-btn prev" type="button" aria-label="{{ __('Scroll back') }}">@include('partials.icon', ['name' => 'chevron-left'])</button>
                    <ol class="rail top-rail" role="list">
                        @foreach($topTen as $movie)
                            <li class="top-item">
                                <span class="top-num" aria-hidden="true">{{ $loop->iteration }}</span>
                                @include('movies.partials.movie-card', ['movie' => $movie])
                            </li>
                        @endforeach
                    </ol>
                    <button class="rail-btn next" type="button" aria-label="{{ __('Scroll forward') }}">@include('partials.icon', ['name' => 'chevron-right'])</button>
                </div>
            </section>

            @if($morePopular->isNotEmpty())
                <section class="movie-row" aria-labelledby="row-more-popular">
                    <div class="row-head"><h2 id="row-more-popular">{{ __('More popular movies') }}</h2></div>
                    <div class="rail-wrap" data-rail>
                        <button class="rail-btn prev" type="button" aria-label="{{ __('Scroll back') }}">@include('partials.icon', ['name' => 'chevron-left'])</button>
                        <div class="rail">
                            @foreach($morePopular as $movie)
                                @include('movies.partials.movie-card', ['movie' => $movie])
                            @endforeach
                        </div>
                        <button class="rail-btn next" type="button" aria-label="{{ __('Scroll forward') }}">@include('partials.icon', ['name' => 'chevron-right'])</button>
                    </div>
                </section>
            @endif
        @else
            <div class="results-header">
                @if($browsing)
                    <h2>{{ __('Popular right now') }}</h2>
                    <span class="muted">{{ __('Search for a title or use the filters to find something specific.') }}</span>
                @elseif($mode === 'search')
                    <h2>{{ __('Search results for “:query”', ['query' => $query]) }}</h2>
                    <span class="muted">
                        @if($filteredLocally)
                            {{ __('Filters applied to the matching titles on this page') }}
                        @else
                            {{ trans_choice(':count movie found|:count movies found', $totalResults, ['count' => number_format($totalResults)]) }}
                        @endif
                        &middot; <a href="{{ route('movies.index') }}">{{ __('Clear') }}</a>
                    </span>
                @else
                    <h2>{{ __('Filtered movies') }}</h2>
                    <span class="muted">
                        {{ trans_choice(':count movie found|:count movies found', $totalResults, ['count' => number_format($totalResults)]) }}
                        &middot; <a href="{{ route('movies.index') }}">{{ __('Clear') }}</a>
                    </span>
                @endif
            </div>

            <div class="movie-grid">
                @foreach($movies as $movie)
                    @include('movies.partials.movie-card', ['movie' => $movie])
                @endforeach
            </div>

        @endif

        {{-- Pagination keeps the current search or filters in the link. --}}
        @if(count($movies) > 0 && $totalPages > 1)
            <nav class="pager" aria-label="{{ __('Pages') }}">
                @if($page > 1)
                    <a href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}" rel="prev"><span class="dir-arrow" aria-hidden="true">&larr;</span> {{ __('Previous') }}</a>
                @else
                    <span class="disabled"><span class="dir-arrow" aria-hidden="true">&larr;</span> {{ __('Previous') }}</span>
                @endif

                <span class="page-status">{{ __('Page :current of :last', ['current' => $page, 'last' => $totalPages]) }}</span>

                @if($page < $totalPages)
                    <a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}" rel="next">{{ __('Next') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></a>
                @else
                    <span class="disabled">{{ __('Next') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></span>
                @endif
            </nav>
        @endif
    @endif

    @include('movies.partials.preview-dialog')
@endsection
