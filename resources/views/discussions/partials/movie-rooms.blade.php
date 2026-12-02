{{-- "Discussions" section on the movie page (S3-11). --}}
<section class="title-section movie-rooms" aria-labelledby="discussions">
<div class="row-head"><h2 id="discussions">{{ __('Discussions') }}</h2></div>

@if(session('discussion_error'))
    <div class="alert alert-error" role="alert">{{ session('discussion_error') }}</div>
@endif

<div class="discussions-layout movie-rooms-layout">
    <div>
        @forelse($discussionRooms as $room)
            @include('discussions.partials.room-card', ['room' => $room])
        @empty
            <div class="empty-state">
                <span class="empty-icon">@include('partials.icon', ['name' => 'message'])</span>
                <p>{{ __('No discussions yet. Start the first one.') }}</p>
            </div>
        @endforelse

        @if($discussionCount > 0)
            <p><a href="{{ route('discussions.index', ['movie' => $movie['id']]) }}">{{ __('All discussions (:count)', ['count' => $discussionCount]) }}</a></p>
        @endif
    </div>

    <form class="card room-create" method="POST" action="{{ route('discussions.store', ['id' => $movie['id']]) }}">
        @csrf
        <h3 class="card-heading">{{ __('Start a discussion') }}</h3>
        <div class="field">
            <label for="room-name">{{ __('Room name') }}</label>
            <input id="room-name" type="text" name="name" value="{{ old('name') }}" minlength="3" maxlength="80" required
                   placeholder="{{ __('e.g. The ending explained') }}" @error('name') aria-invalid="true" aria-describedby="error-name" @enderror>
            @error('name')<p class="field-error" id="error-name">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label class="checkbox">
                <input type="checkbox" name="is_public" value="1" @checked(old('is_public', true))>
                {{ __('Public room (any member can join)') }}
            </label>
        </div>
        <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'plus']) {{ __('Create room') }}</button>
    </form>
</div>
</section>
