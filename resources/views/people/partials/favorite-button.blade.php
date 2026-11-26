{{-- ★ Favourite button on the person page (S3-16). --}}
@if($isFavorite ?? false)
    <form method="POST" action="{{ route('preferences.people.destroy', ['tmdbId' => $person['id']]) }}" data-feature="favorite-person">
        @csrf
        @method('DELETE')
        <button class="btn btn-secondary" type="submit">
            @include('partials.icon', ['name' => 'star']) {{ __('In your favourites') }} · {{ __('Remove') }}
        </button>
    </form>
@else
    <form method="POST" action="{{ route('preferences.people.store', ['tmdbId' => $person['id']]) }}" data-feature="favorite-person">
        @csrf
        <button class="btn btn-primary" type="submit">
            @include('partials.icon', ['name' => 'star']) {{ __('Favourite') }}
        </button>
    </form>
@endif
