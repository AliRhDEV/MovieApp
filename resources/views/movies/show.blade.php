@extends('layouts.app')

@section('title', $movie['title'] ?? 'Movie Details')

@section('content')
    <a class="back-link" href="{{ route('movies.index') }}">
        @include('partials.icon', ['name' => 'arrow-left']) Back to movies
    </a>

    @if($error)
        <div class="alert alert-error" role="alert">{{ $error }}</div>
    @elseif($movie)
        @php
            $director = $director ?? null;
            $runtime = $runtime ?? null;
            $cast = $cast ?? [];
            $genreNames = collect($movie['genres'] ?? [])->pluck('name');
            $genres = $genreNames->implode(', ');
            $posterUrl = !empty($movie['poster_path']) ? 'https://image.tmdb.org/t/p/w500'.$movie['poster_path'] : null;
        @endphp

        <section class="movie-hero">
            @if($posterUrl)
                <div class="backdrop" style="background-image: url('{{ $posterUrl }}');" aria-hidden="true"></div>
            @endif

            <div class="hero-inner">
                <div class="hero-poster">
                    @if($posterUrl)
                        <img src="{{ $posterUrl }}" alt="Poster for {{ $movie['title'] ?? 'movie' }}">
                    @else
                        <div class="poster-fallback">
                            @include('partials.icon', ['name' => 'image'])
                            No poster available
                        </div>
                    @endif
                </div>

                <div class="information">
                    <h1>{{ $movie['title'] ?? 'Untitled' }}</h1>

                    <div class="headline-meta">
                        <span class="big-rating" title="TMDB rating">
                            @include('partials.icon', ['name' => 'star'])
                            {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}
                        </span>
                        @foreach($genreNames as $genreName)
                            <span class="chip">{{ $genreName }}</span>
                        @endforeach
                    </div>

                    <div class="fact-grid facts">
                        <p class="fact"><strong>Director:</strong> {{ $director ?? 'Not available' }}</p>
                        <p class="fact"><strong>Runtime:</strong> {{ $runtime ?? 'Not available' }}</p>
                        <p class="fact"><strong>Release date:</strong> {{ ($movie['release_date'] ?? '') ?: 'Not available' }}</p>
                        <p class="fact"><strong>Rating:</strong> {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}/10</p>
                        <p class="fact"><strong>Genres:</strong> {{ $genres ?: 'Not available' }}</p>
                        <p class="fact"><strong>Original language:</strong> {{ strtoupper(($movie['original_language'] ?? '') ?: 'Not available') }}</p>
                    </div>

                    {{-- Action buttons. Teammates add their own partial file; this page does not need to change. --}}
                    <div class="movie-actions actions">
                        @if(view()->exists('movies.partials.watchlist-button'))
                            @include('movies.partials.watchlist-button', ['movie' => $movie])
                        @else
                            <div class="placeholder" data-placeholder="watchlist">Watchlist button coming soon</div>
                        @endif

                        @if(view()->exists('movies.partials.add-to-list'))
                            @include('movies.partials.add-to-list', ['movie' => $movie])
                        @else
                            <div class="placeholder" data-placeholder="lists">Add to list coming soon</div>
                        @endif
                    </div>

                    <div class="overview">
                        <h2>Overview</h2>
                        <p>{{ ($movie['overview'] ?? '') ?: 'Not available' }}</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="section-title"><h2>Top cast</h2></div>
        @if(count($cast))
            <ul class="cast-grid">
                @foreach($cast as $actor)
                    <li class="cast-card">
                        @if(!empty($actor['profile_path']))
                            <img src="https://image.tmdb.org/t/p/w185{{ $actor['profile_path'] }}"
                                 alt="Photo of {{ $actor['name'] ?? 'actor' }}" loading="lazy">
                        @else
                            <div class="no-photo">{{ mb_strtoupper(mb_substr($actor['name'] ?? '?', 0, 1)) }}</div>
                        @endif
                        <div class="names">
                            <div class="actor">{{ $actor['name'] ?? 'Unknown actor' }}</div>
                            @if(!empty($actor['character']))
                                <div class="character">as {{ $actor['character'] }}</div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">Not available</p>
        @endif

        <div class="section-title"><h2 id="reviews">Reviews</h2></div>

        <div class="reviews-layout">
            <aside class="reviews-aside">
                <div class="card rating-summary">
                    @if($ratingCount)
                        @php($roundedAverage = (int) round($averageRating))
                        <div class="score">{{ number_format($averageRating, 1) }}<small>/5</small></div>
                        <span class="stars" aria-hidden="true">{{ str_repeat('★', $roundedAverage) }}<span class="off">{{ str_repeat('★', 5 - $roundedAverage) }}</span></span>
                        <p>Average user rating: {{ number_format($averageRating, 1) }}/5 ({{ $ratingCount }} {{ \Illuminate\Support\Str::plural('rating', $ratingCount) }})</p>
                    @else
                        <div class="score">&ndash;</div>
                        <span class="stars" aria-hidden="true"><span class="off">★★★★★</span></span>
                        <p>No user ratings yet.</p>
                    @endif
                </div>

                @include('movies.partials.review-form', ['movie' => $movie, 'hasReviewed' => $hasReviewed, 'userReview' => $userReview])
            </aside>

            <div class="reviews-main">
                <form class="review-sort" method="GET" action="{{ route('movies.show', ['id' => $movie['id']]) }}">
                    <span class="muted text-sm">Community reviews</span>
                    <div class="sort-controls">
                        <label for="review-sort">Sort reviews:</label>
                        <select id="review-sort" name="sort">
                            <option value="newest" @selected($reviewSort === 'newest')>Newest</option>
                            <option value="helpful" @selected($reviewSort === 'helpful')>Most helpful</option>
                        </select>
                        <button class="btn btn-secondary btn-sm" type="submit">Apply</button>
                    </div>
                </form>
                @include('movies.partials.reviews', ['reviews' => $reviews, 'reviewSort' => $reviewSort])
            </div>
        </div>
    @endif
@endsection
