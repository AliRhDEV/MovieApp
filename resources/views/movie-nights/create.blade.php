@extends('layouts.app')

@section('title', __('New movie night'))
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('movie-nights.index') }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to movie nights') }}
    </a>

    <header class="page-header">
        <div>
            <h1>{{ __('New movie night') }}</h1>
            <p class="page-subtitle">{{ __('Pick a time and a place or a link. You can invite friends and vote on the movie next.') }}</p>
        </div>
    </header>

    <form class="panel form-card" method="POST" action="{{ route('movie-nights.store') }}">
        @include('movie-nights.partials.form')
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">{{ __('Create movie night') }}</button>
            <a class="btn btn-ghost" href="{{ route('movie-nights.index') }}">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
