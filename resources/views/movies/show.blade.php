@extends('layouts.app')

@section('title', $movie['title'] ?? __('Movie Details'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/assistant.css') }}">
    <style>
        .trailer-frame { position: relative; width: 100%; max-width: 960px; aspect-ratio: 16 / 9; border-radius: var(--radius, 12px); overflow: hidden; background: #000; border: 1px solid var(--border); }
        .trailer-frame iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        .cast-card > a.cast-link { display: block; color: inherit; text-decoration: none; height: 100%; }
        .cast-card > a.cast-link:hover .actor, .cast-card > a.cast-link:focus-visible .actor { text-decoration: underline; }
        .cast-card:focus-within { border-color: var(--border-strong); }
    </style>
@endpush

@section('content')
    <a class="back-link" href="{{ route('movies.index') }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to movies') }}
    </a>
    @if($error)
        @if($unavailable ?? false)
            <x-tmdb-unavailable :message="$error" />
        @else
            <div class="alert alert-error" role="alert">{{ $error }}</div>
        @endif
    @elseif($movie)
        @php
            $director = $director ?? null;
            $runtime = $runtime ?? null;
            $cast = $cast ?? [];
            $genreNames = collect($movie['genres'] ?? [])->pluck('name');
            $genres = $genreNames->implode(', ');
            $posterUrl = !empty($movie['poster_path']) ? 'https://image.tmdb.org/t/p/w500'.$movie['poster_path'] : null;
            $movieTitle = $movie['title'] ?? __('Untitled');
            // S3-19 FR-5, FR-8: only an upcoming (future) release gets a calendar button.
            $isUpcomingRelease = !empty($movie['release_date'])
                && \Illuminate\Support\Carbon::parse($movie['release_date'])->startOfDay()->isFuture();
        @endphp

        <section class="movie-hero">
            @if($posterUrl)
                <div class="backdrop" style="background-image: url('{{ $posterUrl }}');" aria-hidden="true"></div>
            @endif

            <div class="hero-inner">
                <div class="hero-poster">
                    @if($posterUrl)
                        <img src="{{ $posterUrl }}" alt="{{ __('Poster for :title', ['title' => $movieTitle]) }}">
                    @else
                        <div class="poster-fallback">
                            @include('partials.icon', ['name' => 'image'])
                            {{ __('No poster available') }}
                        </div>
                    @endif
                </div>

                <div class="information">
                    <h1>{{ $movieTitle }}</h1>

                    <div class="headline-meta">
                        <span class="big-rating" title="{{ __('TMDB rating') }}">
                            @include('partials.icon', ['name' => 'star'])
                            {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}
                        </span>
                        @foreach($genreNames as $genreName)
                            <span class="chip">{{ $genreName }}</span>
                        @endforeach
                    </div>

                    <div class="fact-grid facts">
                        <p class="fact"><strong>{{ __('Director:') }}</strong> {{ $director ?? __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Runtime:') }}</strong> {{ $runtime ?? __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Release date:') }}</strong> {{ ($movie['release_date'] ?? '') ?: __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Rating:') }}</strong> {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}/10</p>
                        <p class="fact"><strong>{{ __('Genres:') }}</strong> {{ $genres ?: __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Original language:') }}</strong> {{ !empty($movie['original_language']) ? strtoupper($movie['original_language']) : __('Not available') }}</p>
                    </div>

                    {{-- Action buttons. Teammates add their own partial file; this page does not need to change. --}}
                    <div class="movie-actions actions">
                        @if(view()->exists('movies.partials.watchlist-button'))
                            @include('movies.partials.watchlist-button', ['movie' => $movie])
                        @else
                            <div class="placeholder" data-placeholder="watchlist">{{ __('Watchlist button coming soon') }}</div>
                        @endif

                        @if(view()->exists('movies.partials.add-to-list'))
                            @include('movies.partials.add-to-list', ['movie' => $movie])
                        @else
                            <div class="placeholder" data-placeholder="lists">{{ __('Add to list coming soon') }}</div>
                        @endif

                        @if($isUpcomingRelease)
                            @include('movies.partials.add-to-calendar', ['tmdbId' => $movie['id']])
                        @endif
                    </div>

                    <div class="overview">
                        <h2>{{ __('Overview') }}</h2>
                        <p>{{ ($movie['overview'] ?? '') ?: __('Not available') }}</p>
                    </div>
                </div>
            </div>
        </section>

        @include('movies.partials.where-to-watch')

        @if(!empty($trailerKey))
            <div class="section-title"><h2 id="trailer">{{ __('Trailer') }}</h2></div>
            <div class="trailer-frame">
                <iframe src="https://www.youtube-nocookie.com/embed/{{ $trailerKey }}"
                        title="{{ __('Trailer for :title', ['title' => $movie['title'] ?? __('this movie')]) }}"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen></iframe>
            </div>
        @endif

        <div class="section-title"><h2>{{ __('Top cast') }}</h2></div>
        @if(count($cast))
            <ul class="cast-grid">
                @foreach($cast as $actor)
                    <li class="cast-card">
                        @if(!empty($actor['id']))<a class="cast-link" href="{{ route('people.show', ['id' => $actor['id']]) }}">@endif
                            @if(!empty($actor['profile_path']))
                                <img src="https://image.tmdb.org/t/p/w185{{ $actor['profile_path'] }}"
                                     alt="{{ __('Photo of :name', ['name' => $actor['name'] ?? __('actor')]) }}" loading="lazy">
                            @else
                                <div class="no-photo">{{ mb_strtoupper(mb_substr($actor['name'] ?? '?', 0, 1)) }}</div>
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
        @else
            <p class="empty-state">{{ __('Not available') }}</p>
        @endif

        <div class="section-title"><h2 id="reviews">{{ __('Reviews') }}</h2></div>

        <div class="reviews-layout">
            <aside class="reviews-aside">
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

                @include('movies.partials.review-form', ['movie' => $movie, 'hasReviewed' => $hasReviewed, 'userReview' => $userReview])
            </aside>

            <div class="reviews-main">
                @include('movies.partials.review-summary')

                <div class="card" aria-label="{{ __('Community sentiment') }}">
                    <strong>{{ __('Review sentiment') }}</strong>
                    @if($sentimentTotal)
                        <div style="display:flex; width:100%; height:0.75rem; overflow:hidden; border-radius:0.4rem; margin:0.75rem 0" role="img" aria-label="{{ __('Positive :positive%, neutral :neutral%, negative :negative%', [
                            'positive' => round(100 * ($sentimentCounts['positive'] ?? 0) / $sentimentTotal),
                            'neutral' => round(100 * ($sentimentCounts['neutral'] ?? 0) / $sentimentTotal),
                            'negative' => round(100 * ($sentimentCounts['negative'] ?? 0) / $sentimentTotal),
                        ]) }}">
                            @foreach(['positive' => 'var(--chart-positive)', 'neutral' => 'var(--chart-neutral)', 'negative' => 'var(--chart-negative)'] as $mood => $color)
                                <span style="width:{{ 100 * ($sentimentCounts[$mood] ?? 0) / $sentimentTotal }}%; background:{{ $color }}"></span>
                            @endforeach
                        </div>
                        <p>
                            @foreach(\App\Support\Sentiment::LABELS as $mood => $label)
                                {{ __($label) }}: {{ round(100 * ($sentimentCounts[$mood] ?? 0) / $sentimentTotal) }}% ({{ $sentimentCounts[$mood] ?? 0 }}){{ $loop->last ? '' : ' · ' }}
                            @endforeach
                        </p>
                    @else
                        <p>{{ __('No sentiment data yet.') }}</p>
                    @endif
                </div>
                <nav aria-label="{{ __('Filter reviews by sentiment') }}" class="sort-controls" style="margin:1rem 0; flex-wrap:wrap">
                    @foreach(['' => 'All'] + \App\Support\Sentiment::LABELS as $value => $label)
                        <a class="btn btn-sm {{ ($sentiment ?? '') === $value ? 'btn-primary' : 'btn-secondary' }}"
                           href="{{ route('movies.show', array_filter(['id' => $movie['id'], 'sort' => $reviewSort, 'sentiment' => $value])) }}#reviews"
                           @if(($sentiment ?? '') === $value) aria-current="page" @endif>{{ __($label) }}</a>
                    @endforeach
                </nav>
                <form class="review-sort" method="GET" action="{{ route('movies.show', ['id' => $movie['id']]) }}">
                    @if($sentiment)<input type="hidden" name="sentiment" value="{{ $sentiment }}">@endif
                    <span class="muted text-sm">{{ __('Community reviews') }}</span>
                    <div class="sort-controls">
                        <label for="review-sort">{{ __('Sort reviews:') }}</label>
                        <select id="review-sort" name="sort">
                            <option value="newest" @selected($reviewSort === 'newest')>{{ __('Newest') }}</option>
                            <option value="helpful" @selected($reviewSort === 'helpful')>{{ __('Most helpful') }}</option>
                        </select>
                        <button class="btn btn-secondary btn-sm" type="submit">{{ __('Apply') }}</button>
                    </div>
                </form>
                @include('movies.partials.reviews', ['reviews' => $reviews, 'reviewSort' => $reviewSort])
            </div>
        </div>

        @include('discussions.partials.movie-rooms')

        @if(!empty($recommendations))
            <div class="section-title"><h2 id="more-like-this">{{ __('More like this') }}</h2></div>
            <div class="movie-grid">
                @foreach($recommendations as $recommended)
                    @include('movies.partials.movie-card', ['movie' => $recommended])
                @endforeach
            </div>
        @endif
    @endif
@endsection
