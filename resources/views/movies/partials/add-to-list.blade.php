{{-- "Add to list" menu on the details page (S2-21). Loaded automatically by movies/show. --}}
@php $myLists = $myLists ?? collect(); @endphp

<div class="add-to-list" data-feature="add-to-list">
    @if(session('list_status'))
        <p class="list-message success">{{ session('list_status') }}</p>
    @endif
    @if(session('list_error'))
        <p class="list-message error">{{ session('list_error') }}</p>
    @endif
    @error('list_id')
        <p class="list-message error">{{ __('Please choose a list.') }}</p>
    @enderror

    @if($myLists->isEmpty())
        <span class="list-empty">
            {{ __('No lists yet.') }} <a href="{{ route('lists.create') }}">{{ __('Create a list') }}</a> {{ __('to add this movie.') }}
        </span>
    @else
        <form method="POST" action="{{ route('lists.movies.store') }}">
            @csrf
            <input type="hidden" name="tmdb_id" value="{{ $movie['id'] }}">
            <label for="list_id">{{ __('Add to list') }}</label>
            <select name="list_id" id="list_id" required>
                @foreach($myLists as $list)
                    {{-- A movie appears only once per list, so lists that have it are disabled. --}}
                    <option value="{{ $list->id }}" @disabled($list->has_movie)>
                        {{ $list->title }}{{ $list->has_movie ? ' '.__('(already added)') : '' }}
                    </option>
                @endforeach
            </select>
            <button class="btn btn-primary btn-sm" type="submit">
                @include('partials.icon', ['name' => 'plus']) {{ __('Add') }}
            </button>
        </form>
    @endif
</div>
