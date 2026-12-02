{{--
    One list as a card with a cover (My lists, Public lists, profiles).
    $list: a MovieList with movies_count. Optional: $headingTag (h2|h3), $showVisibility, $owner ('link' | 'text' | null).
    The cover shows up to four posters when the controller eager-loads `movies`; otherwise a fanned stack drawn from tokens.
--}}
@php
    $cardTag = $headingTag ?? 'h2';
    $coverMovies = $list->relationLoaded('movies') ? $list->movies->filter(fn ($movie) => $movie->poster_path)->take(4) : collect();
    $coverTone = ['gold', 'blue', 'red', 'plain'][$list->id % 4];
@endphp
<article class="card card-link list-card">
    <a class="list-card-cover list-tone-{{ $coverTone }}" href="{{ route('lists.show', $list) }}" tabindex="-1" aria-hidden="true">
        @if($coverMovies->count() >= 2)
            <span class="list-card-strip">
                @foreach($coverMovies as $coverMovie)
                    <img loading="lazy" src="https://image.tmdb.org/t/p/w185{{ $coverMovie->poster_path }}" alt="">
                @endforeach
            </span>
        @else
            <span class="list-card-fan">
                <span></span><span></span>
                <span>{{ mb_strtoupper(mb_substr($list->title, 0, 1)) }}</span>
            </span>
        @endif
        <span class="list-card-count">@include('partials.icon', ['name' => 'film']) {{ $list->movies_count }}</span>
    </a>

    <div class="list-card-body">
        <{{ $cardTag }} class="card-title"><a href="{{ route('lists.show', $list) }}">{{ $list->title }}</a></{{ $cardTag }}>
        <div class="meta">
            @if($showVisibility ?? false)
                <span class="badge {{ $list->is_public ? 'badge-public' : 'badge-private' }}">
                    @include('partials.icon', ['name' => $list->is_public ? 'globe' : 'lock'])
                    {{ $list->is_public ? __('Public') : __('Private') }}
                </span>
            @endif
            @if(($owner ?? null) === 'link')
                <span>{{ __('By') }} <a href="{{ route('users.show', $list->user) }}">{{ $list->user->name }}</a></span>
                <span class="dot"></span>
            @endif
            <span>{{ trans_choice(':count movie|:count movies', $list->movies_count) }}</span>
        </div>
        @if(($owner ?? null) === 'text')
            <p class="muted list-card-text">{{ __('By :name', ['name' => $list->user->name]) }}</p>
        @elseif($list->description)
            <p class="muted list-card-text">{{ \Illuminate\Support\Str::limit($list->description, 120) }}</p>
        @endif
    </div>
</article>
