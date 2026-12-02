@extends('layouts.app')

@section('title', __('Preferences'))

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'sliders']) {{ __('Account') }}</span>
            <h1>{{ __('Preferences') }}</h1>
            <p class="page-subtitle">{{ __('Pick your favourite genres and see the actors and directors you\'ve favourited. These stay private to you.') }}</p>
        </div>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if(session('favorite_status'))
        <div class="alert alert-success" role="status">{{ session('favorite_status') }}</div>
    @endif
    @if(session('favorite_error'))
        <div class="alert alert-error" role="alert">{{ session('favorite_error') }}</div>
    @endif
    @error('genres')
        <div class="alert alert-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('preferences.update') }}">
        @csrf
        @method('PUT')

        <section class="card s-card prefs-genres">
            <h2>{{ __('Favourite genres') }}</h2>
            <p class="hint">{{ __('Choose up to 8. We\'ll use these to suggest movies you might like.') }}</p>

            <div class="chips genre-chips" role="group" aria-label="{{ __('Favourite genres') }}">
                {{-- Genre names come from config/movies.php in English; each one is a key in lang/*.json. --}}
                @foreach(collect($genres)->map(fn ($label) => __($label))->sort() as $tmdbId => $label)
                    @php $checked = in_array((string) $tmdbId, array_map('strval', $myGenreIds)); @endphp
                    <label class="chip chip-toggle" aria-pressed="{{ $checked ? 'true' : 'false' }}">
                        <input type="checkbox" name="genres[]" value="{{ $tmdbId }}" @checked($checked)>
                        <span class="chip-check" aria-hidden="true">@include('partials.icon', ['name' => 'check'])</span>
                        {{ $label }}
                    </label>
                @endforeach
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ __('Save preferences') }}</button>
            </div>
        </section>
    </form>

    <section class="card s-card prefs-people">
        <h2>{{ __('Favourite people') }}</h2>

        @if($favoritePeople->isEmpty())
            <p class="empty-state">{{ __('You haven\'t favourited any actors or directors yet. Look for the ★ button on a person\'s page.') }}</p>
        @else
            <div class="movie-grid person-grid">
                @foreach($favoritePeople as $person)
                    <div class="person-card card">
                        <a href="{{ route('people.show', $person->tmdb_id) }}" class="card-link person-photo-link">
                            @if($person->profile_path)
                                <img class="person-photo" src="https://image.tmdb.org/t/p/w185{{ $person->profile_path }}" alt="{{ __('Photo of :name', ['name' => $person->name]) }}">
                            @else
                                <div class="person-photo poster-fallback">
                                    @include('partials.icon', ['name' => 'user'])
                                </div>
                            @endif
                            <h3 class="card-title">{{ $person->name }}</h3>
                        </a>
                        <form method="POST" action="{{ route('preferences.people.destroy', ['tmdbId' => $person->tmdb_id]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-ghost btn-sm" type="submit">
                                @include('partials.icon', ['name' => 'trash']) {{ __('Remove') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
