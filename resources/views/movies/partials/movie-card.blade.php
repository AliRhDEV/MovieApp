{{-- One TMDB movie as a poster card. Used on the movies page, movie details (More like this) and actor pages. --}}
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
            <span class="overlay-text">{{ \Illuminate\Support\Str::limit(($movie['overview'] ?? '') ?: 'No overview available.', 140) }}</span>
        </span>
    </a>
    <div class="card-body">
        <h3><a href="{{ $detailsUrl }}">{{ $movie['title'] ?? 'Untitled' }}</a></h3>
        <p class="card-meta">
            <span>{{ ($movie['release_date'] ?? '') ?: 'Unknown' }}</span>
            @isset($subtitle)
                <span>{{ $subtitle }}</span>
            @else
                <span>Rating: {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}/10</span>
            @endisset
        </p>
    </div>
</article>
