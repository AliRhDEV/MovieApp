{{-- "Add to list" menu on the details page (S2-21). Loaded automatically by movies/show. --}}
@php $myLists = $myLists ?? collect(); @endphp

<div class="add-to-list" data-feature="add-to-list"
     style="background:#1f2937; border-radius:8px; padding:10px 14px;">
    @if(session('list_status'))
        <p style="margin:0 0 8px; color:#bbf7d0; font-size:14px;">{{ session('list_status') }}</p>
    @endif
    @if(session('list_error'))
        <p style="margin:0 0 8px; color:#fecaca; font-size:14px;">{{ session('list_error') }}</p>
    @endif
    @error('list_id')
        <p style="margin:0 0 8px; color:#fecaca; font-size:14px;">Please choose a list.</p>
    @enderror

    @if($myLists->isEmpty())
        <span style="color:#9ca3af; font-size:14px;">
            No lists yet. <a href="{{ route('lists.create') }}" style="color:#fca5a5;">Create a list</a> to add this movie.
        </span>
    @else
        <form method="POST" action="{{ route('lists.movies.store') }}"
              style="display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin:0;">
            @csrf
            <input type="hidden" name="tmdb_id" value="{{ $movie['id'] }}">
            <label for="list_id" style="font-size:14px; color:#d1d5db;">Add to list</label>
            <select name="list_id" id="list_id" required
                    style="padding:8px; border-radius:6px; border:1px solid #9ca3af;">
                @foreach($myLists as $list)
                    {{-- A movie appears only once per list, so lists that have it are disabled. --}}
                    <option value="{{ $list->id }}" @disabled($list->has_movie)>
                        {{ $list->title }}{{ $list->has_movie ? ' (already added)' : '' }}
                    </option>
                @endforeach
            </select>
            <button type="submit"
                    style="padding:8px 14px; border:0; border-radius:6px; background:#dc2626; color:#fff; font-weight:bold; cursor:pointer;">
                Add
            </button>
        </form>
    @endif
</div>
