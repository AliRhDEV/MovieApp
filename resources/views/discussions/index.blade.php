@extends('layouts.app')

@section('title', $movie ? 'Discussions about '.$movie->title : 'Discussions')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'message']) Discussions</span>
            @if($movie)
                <h1>Discussions about {{ $movie->title }}</h1>
                <p class="page-subtitle"><a href="{{ route('movies.show', $movie->tmdb_id) }}#discussions">Back to the movie</a></p>
            @else
                <h1>My discussions</h1>
                <p class="page-subtitle">Rooms you have joined, newest activity first. Start a new room from any movie page.</p>
            @endif
        </div>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if($rooms->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'message'])</span>
            <p>{{ $movie ? 'No rooms for this movie yet.' : 'You have not joined any discussion yet. Open a movie and join or start a room.' }}</p>
        </div>
    @else
        <div class="grid-cards">
            @foreach($rooms as $room)
                @include('discussions.partials.room-card', ['room' => $room, 'showMovie' => ! $movie])
            @endforeach
        </div>

        {{ $rooms->links('partials.simple-pager') }}
    @endif
@endsection
