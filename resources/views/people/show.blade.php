@extends('layouts.app')

@section('title', $person['name'] ?? 'Person')

@push('styles')
    <style>
        .person-bio { white-space: pre-line; max-width: 760px; }
        .person-bio-more summary { cursor: pointer; color: var(--accent, #F5B544); font-weight: 600; margin-top: 8px; }
    </style>
@endpush

@section('content')
    <a class="back-link" href="{{ route('movies.index') }}">
        @include('partials.icon', ['name' => 'arrow-left']) Back to movies
    </a>

    @include('people.partials.favorite-flash')

    @if($error)
        <div class="alert alert-error" role="alert">{{ $error }}</div>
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
                        <img src="{{ $photoUrl }}" alt="Photo of {{ $person['name'] ?? 'this person' }}">
                    @else
                        <div class="poster-fallback">
                            @include('partials.icon', ['name' => 'user'])
                            No photo available
                        </div>
                    @endif
                </div>

                <div class="information">
                    <h1>{{ $person['name'] ?? 'Unknown' }}</h1>

                    <div class="person-favorite-action">
                        @include('people.partials.favorite-button', ['person' => $person, 'isFavorite' => $isFavorite])
                    </div>

                    <div class="fact-grid facts">
                        <p class="fact"><strong>Known for:</strong> {{ ($person['known_for_department'] ?? '') ?: 'Not available' }}</p>
                        <p class="fact"><strong>Born:</strong> {{ $born ?? 'Not available' }}</p>
                        @if(!empty($person['deathday']))
                            <p class="fact"><strong>Died:</strong> {{ \Illuminate\Support\Carbon::parse($person['deathday'])->format('j M Y') }}</p>
                        @endif
                    </div>

                    <div class="overview">
                        <h2>Biography</h2>
                        @if($bio === '')
                            <p>Not available</p>
                        @elseif($bioShort === $bio)
                            <p class="person-bio">{{ $bio }}</p>
                        @else
                            <p class="person-bio">{{ $bioShort }}</p>
                            <details class="person-bio-more">
                                <summary>Read full biography</summary>
                                <p class="person-bio">{{ $bio }}</p>
                            </details>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <div class="section-title"><h2>Known for</h2></div>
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
            <p class="empty-state">Not available</p>
        @endif
    @endif
@endsection
