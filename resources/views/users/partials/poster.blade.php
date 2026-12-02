{{--
    Small poster used across the social pages (feed, profile, lists, nights).
    $movie: a Movie model, or an array with 'title' and 'poster_path'.
    Optional: $size (TMDB width, default w185), $alt (empty = decorative), $class.
    Without artwork it draws a "title card" from the theme tokens instead of a grey box.
--}}
@php
    $posterTitle = is_array($movie) ? ($movie['title'] ?? '') : ($movie?->title ?? '');
    $posterPath = is_array($movie) ? ($movie['poster_path'] ?? null) : $movie?->poster_path;
    $posterAlt = $alt ?? '';
@endphp
<span class="s-poster {{ $class ?? '' }}">
    @if($posterPath)
        <img loading="lazy" src="https://image.tmdb.org/t/p/{{ $size ?? 'w185' }}{{ $posterPath }}" alt="{{ $posterAlt }}">
    @else
        <span class="s-titlecard" @if($posterAlt === '') aria-hidden="true" @else role="img" aria-label="{{ $posterAlt }}" @endif>
            @include('partials.icon', ['name' => 'film'])
            <span class="s-titlecard-title">{{ $posterTitle }}</span>
        </span>
    @endif
</span>
