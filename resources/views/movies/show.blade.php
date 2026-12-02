@extends('layouts.app')

@section('title', $movie['title'] ?? __('Movie Details'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/assistant.css') }}">
@endpush

@if(! $error && $movie)
    @php
        $director = $director ?? null;
        $runtime = $runtime ?? null;
        $cast = $cast ?? [];
        $genreNames = collect($movie['genres'] ?? [])->pluck('name');
        $genres = $genreNames->implode(', ');
        $posterUrl = !empty($movie['poster_path']) ? 'https://image.tmdb.org/t/p/w500'.$movie['poster_path'] : null;
        // Cinematic header: the wide backdrop, else the poster (blurred behind), else a gradient.
        $backdropUrl = !empty($movie['backdrop_path']) ? 'https://image.tmdb.org/t/p/w1280'.$movie['backdrop_path'] : null;
        $movieTitle = $movie['title'] ?? __('Untitled');
        $releaseYear = !empty($movie['release_date']) ? substr($movie['release_date'], 0, 4) : null;
        $tmdbScore = number_format((float) ($movie['vote_average'] ?? 0), 1);
        // S3-19 FR-5, FR-8: only an upcoming (future) release gets a calendar button.
        $isUpcomingRelease = !empty($movie['release_date'])
            && \Illuminate\Support\Carbon::parse($movie['release_date'])->startOfDay()->isFuture();
        $listMessageWaiting = session('list_status') || session('list_error') || $errors->has('list_id');
    @endphp

    @section('body-class', 'has-hero')

    @section('hero')
        <section class="title-hero movie-hero {{ $backdropUrl ? 'has-backdrop' : ($posterUrl ? 'has-poster-art' : 'no-art') }}" aria-labelledby="movie-title">
            @if($backdropUrl)
                <img class="hero-art" src="{{ $backdropUrl }}" alt="" fetchpriority="high">
            @elseif($posterUrl)
                <img class="hero-art is-poster" src="{{ $posterUrl }}" alt="">
            @endif

            <div class="container">
                <div class="hero-inner">
                    @if($posterUrl)
                        <div class="hero-poster">
                            <img src="{{ $posterUrl }}" alt="{{ __('Poster for :title', ['title' => $movieTitle]) }}">
                        </div>
                    @endif

                    <div class="information">
                        <a class="back-link hero-crumb" href="{{ route('movies.index') }}">
                            <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to movies') }}
                        </a>

                        <h1 class="title-name" id="movie-title">{{ $movieTitle }}</h1>

                        <p class="art-meta headline-meta">
                            @if($releaseYear)<span>{{ $releaseYear }}</span>@endif
                            @if($runtime)<span>{{ $runtime }}</span>@endif
                            @if(!empty($movie['original_language']))<span class="art-tag">{{ strtoupper($movie['original_language']) }}</span>@endif
                            @if($genres !== '')<span>{{ $genreNames->implode(' · ') }}</span>@endif
                        </p>

                        <div class="scorebar">
                            <div class="score big-rating" title="{{ __('TMDB rating') }}">
                                <span class="score-box">@include('partials.icon', ['name' => 'star'])</span>
                                <span class="score-text">
                                    <span class="score-value">{{ $tmdbScore }}<small>/10</small></span>
                                    <span class="score-label">{{ __('TMDB rating') }}</span>
                                </span>
                            </div>
                            <div class="score">
                                <span class="score-box is-members">@include('partials.icon', ['name' => 'users'])</span>
                                <span class="score-text">
                                    @if($ratingCount)
                                        <span class="score-value">{{ number_format($averageRating, 1) }}<small>/5</small></span>
                                        <span class="score-label">{{ __('Members') }} · {{ trans_choice(':count review|:count reviews', $ratingCount) }}</span>
                                    @else
                                        <span class="score-value">&ndash;</span>
                                        <span class="score-label">{{ __('No user ratings yet.') }}</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        {{-- Action buttons. Teammates add their own partial file; this page does not need to change. --}}
                        <div class="movie-actions actions art-actions on-art {{ !empty($trailerKey) ? 'has-trailer' : '' }}">
                            @if(!empty($trailerKey))
                                <button class="btn btn-light btn-lg" type="button" data-dialog-open="trailer-player">
                                    @include('partials.icon', ['name' => 'play', 'class' => 'icon-fill']) {{ __('Play trailer') }}
                                </button>
                            @endif

                            @if(view()->exists('movies.partials.watchlist-button'))
                                @include('movies.partials.watchlist-button', ['movie' => $movie])
                            @else
                                <div class="placeholder" data-placeholder="watchlist">{{ __('Watchlist button coming soon') }}</div>
                            @endif

                            @if(view()->exists('movies.partials.add-to-list'))
                                <button class="btn-circle" type="button" data-dialog-open="list-dialog"
                                        aria-label="{{ __('Add to list') }}" title="{{ __('Add to list') }}">
                                    @include('partials.icon', ['name' => 'list'])
                                </button>
                            @else
                                <div class="placeholder" data-placeholder="lists">{{ __('Add to list coming soon') }}</div>
                            @endif

                            @php($reviewLinkLabel = $hasReviewed ? __('Your review') : __('Write a review'))
                            <a class="btn-circle" href="#reviews" aria-label="{{ $reviewLinkLabel }}" title="{{ $reviewLinkLabel }}">
                                @include('partials.icon', ['name' => 'star'])
                            </a>

                            @if($isUpcomingRelease)
                                @include('movies.partials.add-to-calendar', ['tmdbId' => $movie['id']])
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <nav class="section-nav" aria-label="{{ __('Movie sections') }}" data-section-nav>
            <div class="container">
                <div class="section-nav-links">
                    <a href="#overview">{{ __('Overview') }}</a>
                    <a href="#where-to-watch">{{ __('Where to watch') }}</a>
                    <a href="#cast">{{ __('Top cast') }}</a>
                    <a href="#reviews">{{ __('Reviews') }}@if($ratingCount)<span class="count">{{ $ratingCount }}</span>@endif</a>
                    <a href="#discussions">{{ __('Discussions') }}</a>
                    @if(!empty($recommendations))
                        <a href="#more-like-this">{{ __('More like this') }}</a>
                    @endif
                </div>
            </div>
        </nav>
    @endsection
@endif

@section('content')
    @if($error || ! $movie)
        <a class="back-link" href="{{ route('movies.index') }}">
            <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to movies') }}
        </a>
    @endif
    @if($error)
        @if($unavailable ?? false)
            <x-tmdb-unavailable :message="$error" />
        @else
            <div class="alert alert-error" role="alert">{{ $error }}</div>
        @endif
    @elseif($movie)
        <div class="title-body">
            <div class="title-main">
                <section class="title-section overview" aria-labelledby="overview">
                    <h2 class="title-section-heading" id="overview">{{ __('Overview') }}</h2>
                    <p class="lede">{{ ($movie['overview'] ?? '') ?: __('Not available') }}</p>

                    <div class="fact-grid facts">
                        <p class="fact"><strong>{{ __('Director:') }}</strong> {{ $director ?? __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Runtime:') }}</strong> {{ $runtime ?? __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Release date:') }}</strong> {{ ($movie['release_date'] ?? '') ?: __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Rating:') }}</strong> {{ $tmdbScore }}/10</p>
                        <p class="fact"><strong>{{ __('Genres:') }}</strong> {{ $genres ?: __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Original language:') }}</strong> {{ !empty($movie['original_language']) ? strtoupper($movie['original_language']) : __('Not available') }}</p>
                    </div>
                </section>

                <section class="title-section" aria-labelledby="cast">
                    <h2 class="title-section-heading" id="cast">{{ __('Top cast') }}</h2>
                    @if(count($cast))
                        <div class="rail-wrap" data-rail>
                            <button class="rail-btn prev" type="button" aria-label="{{ __('Scroll back') }}">@include('partials.icon', ['name' => 'chevron-left'])</button>
                            <ul class="cast-grid rail cast-rail" role="list">
                                @foreach($cast as $actor)
                                    <li class="cast-card">
                                        @if(!empty($actor['id']))<a class="cast-link" href="{{ route('people.show', ['id' => $actor['id']]) }}">@endif
                                            @if(!empty($actor['profile_path']))
                                                <img src="https://image.tmdb.org/t/p/w185{{ $actor['profile_path'] }}"
                                                     alt="{{ __('Photo of :name', ['name' => $actor['name'] ?? __('actor')]) }}" loading="lazy">
                                            @else
                                                <div class="no-photo" aria-hidden="true">{{ mb_strtoupper(mb_substr($actor['name'] ?? '?', 0, 1)) }}</div>
                                            @endif
                                            <div class="names">
                                                <div class="actor">{{ $actor['name'] ?? __('Unknown actor') }}</div>
                                                @if(!empty($actor['character']))
                                                    <div class="character">{{ __('as :character', ['character' => $actor['character']]) }}</div>
                                                @endif
                                            </div>
                                        @if(!empty($actor['id']))</a>@endif
                                    </li>
                                @endforeach
                            </ul>
                            <button class="rail-btn next" type="button" aria-label="{{ __('Scroll forward') }}">@include('partials.icon', ['name' => 'chevron-right'])</button>
                        </div>
                    @else
                        <p class="empty-state">{{ __('Not available') }}</p>
                    @endif
                </section>
            </div>

            <aside class="title-side">
                @include('movies.partials.where-to-watch')
            </aside>
        </div>

        <section class="title-section reviews-section" aria-labelledby="reviews">
            <div class="row-head">
                <h2 id="reviews">{{ __('Reviews') }}</h2>
                @if($ratingCount)
                    <span class="muted text-sm">{{ trans_choice(':count review|:count reviews', $ratingCount) }}</span>
                @endif
            </div>

            <div class="reviews-layout">
                <aside class="reviews-aside" aria-label="{{ __('Community reviews') }}">
                    <div class="card rating-summary">
                        @if($ratingCount)
                            @php($roundedAverage = (int) round($averageRating))
                            <div class="score">{{ number_format($averageRating, 1) }}<small>/5</small></div>
                            <span class="stars" aria-hidden="true">{{ str_repeat('★', $roundedAverage) }}<span class="off">{{ str_repeat('★', 5 - $roundedAverage) }}</span></span>
                            <p>{{ trans_choice('Average user rating: :average/5 (:count rating)|Average user rating: :average/5 (:count ratings)', $ratingCount, ['average' => number_format($averageRating, 1)]) }}</p>
                        @else
                            <div class="score">&ndash;</div>
                            <span class="stars" aria-hidden="true"><span class="off">★★★★★</span></span>
                            <p>{{ __('No user ratings yet.') }}</p>
                        @endif
                    </div>

                    @include('movies.partials.review-summary')

                    <div class="card sentiment-card" aria-label="{{ __('Community sentiment') }}">
                        <strong>{{ __('Review sentiment') }}</strong>
                        @if($sentimentTotal)
                            <div class="sentiment-bar" role="img" aria-label="{{ __('Positive :positive%, neutral :neutral%, negative :negative%', [
                                'positive' => round(100 * ($sentimentCounts['positive'] ?? 0) / $sentimentTotal),
                                'neutral' => round(100 * ($sentimentCounts['neutral'] ?? 0) / $sentimentTotal),
                                'negative' => round(100 * ($sentimentCounts['negative'] ?? 0) / $sentimentTotal),
                            ]) }}">
                                @foreach(['positive', 'neutral', 'negative'] as $mood)
                                    <span class="is-{{ $mood }}" style="width:{{ 100 * ($sentimentCounts[$mood] ?? 0) / $sentimentTotal }}%"></span>
                                @endforeach
                            </div>
                            <p class="sentiment-legend">
                                @foreach(\App\Support\Sentiment::LABELS as $mood => $label)
                                    <span class="is-{{ $mood }}">{{ __($label) }}: {{ round(100 * ($sentimentCounts[$mood] ?? 0) / $sentimentTotal) }}% ({{ $sentimentCounts[$mood] ?? 0 }})</span>
                                @endforeach
                            </p>
                        @else
                            <p class="muted">{{ __('No sentiment data yet.') }}</p>
                        @endif

                        <nav aria-label="{{ __('Filter reviews by sentiment') }}" class="sort-controls sentiment-filter">
                            @foreach(['' => 'All'] + \App\Support\Sentiment::LABELS as $value => $label)
                                <a class="btn btn-sm {{ ($sentiment ?? '') === $value ? 'btn-primary' : 'btn-secondary' }}"
                                   href="{{ route('movies.show', array_filter(['id' => $movie['id'], 'sort' => $reviewSort, 'sentiment' => $value])) }}#reviews"
                                   @if(($sentiment ?? '') === $value) aria-current="page" @endif>{{ __($label) }}</a>
                            @endforeach
                        </nav>
                    </div>
                </aside>

                <div class="reviews-main">
                    @include('movies.partials.review-form', ['movie' => $movie, 'hasReviewed' => $hasReviewed, 'userReview' => $userReview])

                    <form class="review-sort" method="GET" action="{{ route('movies.show', ['id' => $movie['id']]) }}">
                        @if($sentiment)<input type="hidden" name="sentiment" value="{{ $sentiment }}">@endif
                        <h3 class="review-list-title">{{ __('Community reviews') }}</h3>
                        <div class="sort-controls">
                            <label for="review-sort">{{ __('Sort reviews:') }}</label>
                            <select id="review-sort" name="sort">
                                <option value="newest" @selected($reviewSort === 'newest')>{{ __('Newest') }}</option>
                                <option value="helpful" @selected($reviewSort === 'helpful')>{{ __('Most helpful') }}</option>
                            </select>
                            <button class="btn btn-secondary btn-sm" type="submit">{{ __('Apply') }}</button>
                        </div>
                    </form>
                    <div class="review-list">
                        @include('movies.partials.reviews', ['reviews' => $reviews, 'reviewSort' => $reviewSort])
                    </div>
                </div>
            </div>
        </section>

        @include('discussions.partials.movie-rooms')

        @if(!empty($recommendations))
            <section class="title-section movie-row" aria-labelledby="more-like-this">
                <div class="row-head"><h2 id="more-like-this">{{ __('More like this') }}</h2></div>
                <div class="rail-wrap" data-rail>
                    <button class="rail-btn prev" type="button" aria-label="{{ __('Scroll back') }}">@include('partials.icon', ['name' => 'chevron-left'])</button>
                    <div class="rail">
                        @foreach($recommendations as $recommended)
                            @include('movies.partials.movie-card', ['movie' => $recommended])
                        @endforeach
                    </div>
                    <button class="rail-btn next" type="button" aria-label="{{ __('Scroll forward') }}">@include('partials.icon', ['name' => 'chevron-right'])</button>
                </div>
            </section>
            @include('movies.partials.preview-dialog')
        @endif

        @if(!empty($trailerKey))
            {{-- The player loads only when opened, and movies.js clears it on close so the sound stops. --}}
            <dialog class="ui-dialog trailer-dialog" id="trailer-player" aria-labelledby="trailer" data-trailer>
                <div class="trailer-head">
                    <h2 id="trailer">{{ __('Trailer') }} <span class="muted">· {{ $movieTitle }}</span></h2>
                    <button class="dialog-close" type="button" data-dialog-close aria-label="{{ __('Close') }}">
                        @include('partials.icon', ['name' => 'x'])
                    </button>
                </div>
                <div class="trailer-frame">
                    <iframe data-src="https://www.youtube-nocookie.com/embed/{{ $trailerKey }}?autoplay=1&rel=0"
                            title="{{ __('Trailer for :title', ['title' => $movie['title'] ?? __('this movie')]) }}"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allow="autoplay; accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                            allowfullscreen></iframe>
                </div>
            </dialog>
        @endif

        @if(view()->exists('movies.partials.add-to-list'))
            <dialog class="ui-dialog list-dialog" id="list-dialog" aria-labelledby="list-dialog-title" @if($listMessageWaiting) data-open-on-load @endif>
                <button class="dialog-close" type="button" data-dialog-close aria-label="{{ __('Close') }}">
                    @include('partials.icon', ['name' => 'x'])
                </button>
                <div class="dialog-body">
                    <h2 id="list-dialog-title">{{ __('Add to list') }}</h2>
                    <p class="muted text-sm">{{ $movieTitle }}</p>
                    @include('movies.partials.add-to-list', ['movie' => $movie])
                </div>
            </dialog>
        @endif

        @include('movies.partials.movies-script')
    @endif
@endsection
