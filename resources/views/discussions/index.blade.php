@extends('layouts.app')

@section('title', $movie ? __('Discussions about :title', ['title' => $movie->title]) : __('Discussions'))

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'message']) {{ __('Discussions') }}</span>
            @if($movie)
                <h1>{{ __('Discussions about :title', ['title' => $movie->title]) }}</h1>
                <p class="page-subtitle"><a href="{{ route('movies.show', $movie->tmdb_id) }}#discussions">{{ __('Back to the movie') }}</a></p>
            @else
                <h1>{{ __('My discussions') }}</h1>
                <p class="page-subtitle">{{ __('Rooms you have joined, newest activity first. Start a new room from any movie page.') }}</p>
            @endif
        </div>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if($rooms->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'message'])</span>
            <p>{{ $movie ? __('No rooms for this movie yet.') : __('You have not joined any discussion yet. Open a movie and join or start a room.') }}</p>
        </div>
    @else
        <div class="grid-cards room-grid">
            @foreach($rooms as $room)
                @include('discussions.partials.room-card', ['room' => $room, 'showMovie' => ! $movie])
            @endforeach
        </div>

        {{ $rooms->links('partials.simple-pager') }}
    @endif
@endsection
