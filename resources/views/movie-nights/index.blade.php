@extends('layouts.app')

@section('title', 'Movie nights')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'calendar']) Movie nights</span>
            <h1>Movie nights</h1>
            <p class="page-subtitle">Host a night with friends, or see the nights you are invited to.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('movie-nights.create') }}">
            @include('partials.icon', ['name' => 'plus']) New movie night
        </a>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <nav class="tabs" aria-label="Movie nights">
        @foreach(['hosting' => 'Hosting', 'invited' => 'Invited', 'past' => 'Past'] as $value => $label)
            <a href="{{ route('movie-nights.index', ['tab' => $value]) }}"
               @if($tab === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if($nights->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'calendar'])</span>
            @if($tab === 'hosting')
                <p>You are not hosting any movie night yet. <a href="{{ route('movie-nights.create') }}">Create one!</a></p>
            @elseif($tab === 'invited')
                <p>Nobody has invited you yet.</p>
            @else
                <p>No past or cancelled movie nights.</p>
            @endif
        </div>
    @else
        <div class="grid-cards">
            @foreach($nights as $night)
                @include('movie-nights.partials.night-card', ['night' => $night])
            @endforeach
        </div>

        {{ $nights->links('partials.simple-pager') }}
    @endif
@endsection
