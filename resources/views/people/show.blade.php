@extends('layouts.app')

@section('title', $person['name'] ?? __('Person'))

@push('styles')
    <style>
        .person-bio { white-space: pre-line; max-width: 760px; }
        .person-bio-more summary { cursor: pointer; color: var(--accent); font-weight: 600; margin-top: 8px; }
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
    @elseif($person)
        @php
            $photoUrl = !empty($person['profile_path']) ? 'https://image.tmdb.org/t/p/w500'.$person['profile_path'] : null;
            $bio = trim((string) ($person['biography'] ?? ''));
            $bioShort = \Illuminate\Support\Str::limit($bio, 700);
        @endphp

        <section class="movie-hero">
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

        <div class="section-title"><h2>{{ __('Known for') }}</h2></div>
        @if(count($knownFor))
            <div class="movie-grid">
                @foreach($knownFor as $movie)
                    @include('movies.partials.movie-card', [
                        'movie' => $movie,
                        'subtitle' => $movie['role'],
                    ])
                @endforeach
            </div>
        @else
            <p class="empty-state">{{ __('Not available') }}</p>
        @endif
    @endif
@endsection
