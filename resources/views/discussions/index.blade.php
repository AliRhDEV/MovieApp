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

    @if($rooms->isEmpty())
        <x-empty-state icon="message"
            :title="$movie ? __('No rooms for this movie yet.') : __('You have not joined any discussion yet.')"
            :text="$movie ? __('Start the first room from the movie page.') : __('Open a movie to join or start a room.')"
            :action="$movie ? ['label' => __('Open the movie'), 'url' => route('movies.show', ['id' => $movie->tmdb_id])] : ['label' => __('Open a movie'), 'url' => route('movies.index')]" />
    @else
        <div class="grid-cards room-grid">
            @foreach($rooms as $room)
                @include('discussions.partials.room-card', ['room' => $room, 'showMovie' => ! $movie])
            @endforeach
        </div>

        {{ $rooms->links('partials.simple-pager') }}
    @endif
@endsection
