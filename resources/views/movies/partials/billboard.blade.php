{{-- Full-bleed billboard for the most popular movie (movies/index, first page of "Popular right now").
     Artwork: backdrop, else the poster, else a gradient. The title is a heading, not a link, so the
     movie keeps a single link named after its title (its tile in the Top 10 row). --}}
@php
    $featureTitle = $movie['title'] ?? __('Untitled');
    $featureUrl = route('movies.show', ['id' => $movie['id']]);
    $featureYear = !empty($movie['release_date']) ? substr($movie['release_date'], 0, 4) : '';
    $featureRating = number_format((float) ($movie['vote_average'] ?? 0), 1);
    $featureArt = !empty($movie['backdrop_path'])
        ? 'https://image.tmdb.org/t/p/w1280'.$movie['backdrop_path']
        : (!empty($movie['poster_path']) ? 'https://image.tmdb.org/t/p/w780'.$movie['poster_path'] : null);
    $featureGenres = collect($movie['genre_ids'] ?? [])
        ->map(fn ($id) => isset($genres[$id]) ? __($genres[$id]) : null)
        ->filter()
        ->take(3);
    $featureOverview = ($movie['overview'] ?? '') ?: __('No overview available.');
@endphp
<section class="billboard" aria-labelledby="billboard-title" data-preview-card
         data-title="{{ $featureTitle }}" data-year="{{ $featureYear }}" data-rating="{{ $featureRating }}" data-url="{{ $featureUrl }}"
         data-image="{{ $featureArt ?? '' }}" data-overview="{{ \Illuminate\Support\Str::limit($featureOverview, 600) }}">
    @if($featureArt)
        <img class="billboard-art {{ empty($movie['backdrop_path']) ? 'is-poster' : '' }}" src="{{ $featureArt }}" alt="" fetchpriority="high">
    @endif
    <div class="container">
        <div class="billboard-content">
            <p class="billboard-rank">
                <span class="top-badge" aria-hidden="true">{{ __('Top 10') }}</span>
                {{ __('#1 in popular movies') }}
            </p>
            <h2 class="billboard-title" id="billboard-title">{{ $featureTitle }}</h2>
            <p class="art-meta">
                @if($featureYear !== '')<span>{{ $featureYear }}</span>@endif
                <span class="art-score">@include('partials.icon', ['name' => 'star']) {{ $featureRating }}</span>
                @if($featureGenres->isNotEmpty())<span>{{ $featureGenres->implode(' · ') }}</span>@endif
            </p>
            <p class="billboard-text">{{ $featureOverview }}</p>
            <div class="art-actions on-art">
                <a class="btn btn-light btn-lg" href="{{ $featureUrl }}">
                    @include('partials.icon', ['name' => 'film']) {{ __('Open movie') }}
                </a>
                <button class="btn btn-glass btn-lg" type="button" data-dialog-open="movie-preview" data-preview-open>
                    @include('partials.icon', ['name' => 'info']) {{ __('More info') }}
                </button>
                @isset($watchlistTmdbIds)
                    @php($featureSaved = in_array((int) $movie['id'], $watchlistTmdbIds, true))
                    <form class="billboard-watchlist" method="POST"
                          action="{{ $featureSaved ? route('watchlist.remove', ['tmdbId' => $movie['id']]) : route('watchlist.store') }}">
                        @csrf
                        @if($featureSaved)
                            @method('DELETE')
                        @else
                            <input type="hidden" name="tmdb_id" value="{{ $movie['id'] }}">
                        @endif
                        <button class="btn-circle" type="submit" aria-pressed="{{ $featureSaved ? 'true' : 'false' }}"
                                aria-label="{{ $featureSaved
                                    ? __('Remove :title from watchlist', ['title' => $featureTitle])
                                    : __('Add :title to watchlist', ['title' => $featureTitle]) }}">
                            @include('partials.icon', ['name' => $featureSaved ? 'check' : 'plus'])
                        </button>
                    </form>
                @endisset
            </div>
        </div>
    </div>
</section>
