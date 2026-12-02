{{-- One TMDB movie as a poster tile. Used on the movies page, movie details (More like this), For you,
     the assistant and actor pages. In a .movie-grid the title sits under the poster; in a .rail the
     title and actions slide in over the poster on hover or focus. The info button fills the shared
     preview dialog (movies/partials/preview-dialog) from the data-* attributes below (movies.js). --}}
@php
    $detailsUrl = route('movies.show', ['id' => $movie['id']]);
    $cardTitle = $movie['title'] ?? __('Untitled');
    $cardRating = number_format((float) ($movie['vote_average'] ?? 0), 1);
    $cardYear = !empty($movie['release_date']) ? substr($movie['release_date'], 0, 4) : '';
    $cardImage = !empty($movie['backdrop_path'])
        ? 'https://image.tmdb.org/t/p/w780'.$movie['backdrop_path']
        : (!empty($movie['poster_path']) ? 'https://image.tmdb.org/t/p/w500'.$movie['poster_path'] : '');
    $cardCaptionId = 'card-title-'.$movie['id'].'-'.\Illuminate\Support\Str::random(4);
@endphp
<article class="movie-card tile-card" data-preview-card
         data-year="{{ $cardYear }}" data-rating="{{ $cardRating }}" data-image="{{ $cardImage }}" data-url="{{ $detailsUrl }}"
         data-overview="{{ \Illuminate\Support\Str::limit(($movie['overview'] ?? '') ?: __('No overview available.'), 600) }}">
    <a class="poster-wrap" href="{{ $detailsUrl }}" tabindex="-1" aria-hidden="true">
        @if(!empty($movie['poster_path']))
            <img loading="lazy" decoding="async"
                 src="https://image.tmdb.org/t/p/w342{{ $movie['poster_path'] }}"
                 alt="{{ __('Poster for :title', ['title' => $cardTitle]) }}">
        @else
            <div class="poster-fallback" data-title="{{ $cardTitle }}">
                @include('partials.icon', ['name' => 'film'])
                <span class="fallback-note">{{ __('No poster available') }}</span>
            </div>
        @endif
        <span class="rating-pill">
            @include('partials.icon', ['name' => 'star'])
            {{ $cardRating }}
        </span>
        <span class="overlay">
            <span class="overlay-text">{{ \Illuminate\Support\Str::limit(($movie['overview'] ?? '') ?: __('No overview available.'), 140) }}</span>
        </span>
    </a>
    <div class="tile-info">
        <div class="card-body">
            <h3 id="{{ $cardCaptionId }}"><a href="{{ $detailsUrl }}">{{ $cardTitle }}</a></h3>
            <p class="card-meta">
                <span>{{ ($movie['release_date'] ?? '') ?: __('Unknown') }}</span>
                @isset($subtitle)
                    <span>{{ $subtitle }}</span>
                @else
                    <span>{{ __('Rating: :value/10', ['value' => $cardRating]) }}</span>
                @endisset
            </p>
        </div>
        <div class="card-actions">
            <button class="tile-btn" type="button" data-dialog-open="movie-preview" data-preview-open
                    aria-describedby="{{ $cardCaptionId }}" aria-label="{{ __('More info') }}" title="{{ __('More info') }}">
                @include('partials.icon', ['name' => 'info'])
            </button>
            @isset($watchlistTmdbIds)
                @php($cardInWatchlist = in_array((int) $movie['id'], $watchlistTmdbIds, true))
                <form class="card-watchlist" method="POST"
                      action="{{ $cardInWatchlist ? route('watchlist.remove', ['tmdbId' => $movie['id']]) : route('watchlist.store') }}">
                    @csrf
                    @if($cardInWatchlist)
                        @method('DELETE')
                    @else
                        <input type="hidden" name="tmdb_id" value="{{ $movie['id'] }}">
                    @endif
                    <button type="submit"
                            class="btn btn-icon tile-btn {{ $cardInWatchlist ? 'btn-primary' : 'btn-secondary' }}"
                            aria-pressed="{{ $cardInWatchlist ? 'true' : 'false' }}"
                            aria-label="{{ $cardInWatchlist
                                ? __('Remove :title from watchlist', ['title' => $movie['title'] ?? __('movie')])
                                : __('Add :title to watchlist', ['title' => $movie['title'] ?? __('movie')]) }}">
                        @include('partials.icon', ['name' => $cardInWatchlist ? 'check' : 'plus'])
                    </button>
                </form>
            @endisset
        </div>
    </div>
</article>
