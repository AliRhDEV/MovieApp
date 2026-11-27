{{-- One TMDB movie as a poster card. Used on the movies page, movie details (More like this) and actor pages. --}}
@php
    $detailsUrl = route('movies.show', ['id' => $movie['id']]);
    $cardTitle = $movie['title'] ?? __('Untitled');
@endphp
<article class="movie-card">
    <a class="poster-wrap" href="{{ $detailsUrl }}" tabindex="-1" aria-hidden="true">
        @if(!empty($movie['poster_path']))
            <img loading="lazy"
                 src="https://image.tmdb.org/t/p/w342{{ $movie['poster_path'] }}"
                 alt="{{ __('Poster for :title', ['title' => $cardTitle]) }}">
        @else
            <div class="poster-fallback">
                @include('partials.icon', ['name' => 'image'])
                {{ __('No poster available') }}
            </div>
        @endif
        <span class="rating-pill">
            @include('partials.icon', ['name' => 'star'])
            {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}
        </span>
        <span class="overlay">
            <span class="overlay-text">{{ \Illuminate\Support\Str::limit(($movie['overview'] ?? '') ?: __('No overview available.'), 140) }}</span>
        </span>
    </a>
    <div class="card-body">
        <h3><a href="{{ $detailsUrl }}">{{ $cardTitle }}</a></h3>
        <p class="card-meta">
            <span>{{ ($movie['release_date'] ?? '') ?: __('Unknown') }}</span>
            @isset($subtitle)
                <span>{{ $subtitle }}</span>
            @else
                <span>{{ __('Rating: :value/10', ['value' => number_format((float) ($movie['vote_average'] ?? 0), 1)]) }}</span>
            @endisset
        </p>
    </div>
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
                    class="btn btn-icon {{ $cardInWatchlist ? 'btn-primary' : 'btn-secondary' }}"
                    aria-pressed="{{ $cardInWatchlist ? 'true' : 'false' }}"
                    aria-label="{{ $cardInWatchlist
                        ? __('Remove :title from watchlist', ['title' => $movie['title'] ?? __('movie')])
                        : __('Add :title to watchlist', ['title' => $movie['title'] ?? __('movie')]) }}">
                @include('partials.icon', ['name' => 'bookmark'])
            </button>
        </form>
    @endisset
</article>
