{{-- Watchlist button on the movie page (S3-01). Loaded automatically by movies/show. --}}
@if($inWatchlist ?? false)
    <form method="POST" action="{{ route('watchlist.remove', ['tmdbId' => $movie['id']]) }}" data-feature="watchlist">
        @csrf
        @method('DELETE')
        <button class="btn btn-secondary" type="submit">
            @include('partials.icon', ['name' => 'bookmark']) {{ __('In your watchlist') }} ✓ · {{ __('Remove') }}
        </button>
    </form>
@else
    <form method="POST" action="{{ route('watchlist.store') }}" data-feature="watchlist">
        @csrf
        <input type="hidden" name="tmdb_id" value="{{ $movie['id'] }}">
        <button class="btn btn-primary" type="submit">
            @include('partials.icon', ['name' => 'bookmark']) {{ __('Add to watchlist') }}
        </button>
    </form>
@endif
