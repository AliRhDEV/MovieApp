@extends('layouts.app')

@section('title', $person['name'] ?? __('Person'))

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
    @elseif($person)
        @php
            $photoUrl = !empty($person['profile_path']) ? 'https://image.tmdb.org/t/p/w500'.$person['profile_path'] : null;
            $bio = trim((string) ($person['biography'] ?? ''));
            $bioShort = \Illuminate\Support\Str::limit($bio, 700);
        @endphp

        <section class="movie-hero person-hero">
            <div class="hero-inner">
                <div class="hero-poster">
                    @if($photoUrl)
                        <img src="{{ $photoUrl }}" alt="{{ __('Photo of :name', ['name' => $person['name'] ?? __('this person')]) }}">
                    @else
                        <div class="poster-fallback">
                            @include('partials.icon', ['name' => 'user'])
                            {{ __('No photo available') }}
                        </div>
                    @endif
                </div>

                <div class="information">
                    <h1>{{ $person['name'] ?? __('Unknown') }}</h1>

                    <div class="person-favorite-action">
                        @include('people.partials.favorite-button', ['person' => $person, 'isFavorite' => $isFavorite])
                    </div>
                    <p class="person-connections-link">
                        <a class="btn btn-secondary" href="{{ route('connections.index', ['from' => $person['id']]) }}">
                            @include('partials.icon', ['name' => 'users']) {{ __('See connections') }}
                        </a>
                    </p>

                    <div class="fact-grid facts">
                        <p class="fact"><strong>{{ __('Known for:') }}</strong> {{ ($person['known_for_department'] ?? '') ?: __('Not available') }}</p>
                        <p class="fact"><strong>{{ __('Born:') }}</strong> {{ $born ?? __('Not available') }}</p>
                        @if(!empty($person['deathday']))
                            <p class="fact"><strong>{{ __('Died:') }}</strong> {{ \Illuminate\Support\Carbon::parse($person['deathday'])->translatedFormat('j M Y') }}</p>
                        @endif
                    </div>

                    <div class="overview">
                        <h2>{{ __('Biography') }}</h2>
                        @if($bio === '')
                            <p>{{ __('Not available') }}</p>
                        @elseif($bioShort === $bio)
                            <p class="person-bio">{{ $bio }}</p>
                        @else
                            <p class="person-bio">{{ $bioShort }}</p>
                            <details class="person-bio-more">
                                <summary>{{ __('Read full biography') }}</summary>
                                <p class="person-bio">{{ $bio }}</p>
                            </details>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="movie-row" aria-labelledby="known-for">
            <div class="row-head"><h2 id="known-for">{{ __('Known for') }}</h2></div>
            @if(count($knownFor))
                <div class="rail-wrap" data-rail>
                    <button class="rail-btn prev" type="button" aria-label="{{ __('Scroll back') }}">@include('partials.icon', ['name' => 'chevron-left'])</button>
                    <div class="rail">
                        @foreach($knownFor as $movie)
                            @include('movies.partials.movie-card', [
                                'movie' => $movie,
                                'subtitle' => $movie['role'],
                            ])
                        @endforeach
                    </div>
                    <button class="rail-btn next" type="button" aria-label="{{ __('Scroll forward') }}">@include('partials.icon', ['name' => 'chevron-right'])</button>
                </div>
            @else
                <p class="empty-state">{{ __('Not available') }}</p>
            @endif
        </section>

        @include('movies.partials.preview-dialog')
    @endif
@endsection
