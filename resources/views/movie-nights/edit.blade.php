@extends('layouts.app')

@section('title', __('Edit :title', ['title' => $night->title]))
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('movie-nights.show', $night) }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to the movie night') }}
    </a>

    <header class="page-header">
        <div>
            <h1>{{ __('Edit movie night') }}</h1>
        </div>
    </header>

    <form class="panel form-card" method="POST" action="{{ route('movie-nights.update', $night) }}">
        @method('PUT')
        @include('movie-nights.partials.form')
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">{{ __('Save changes') }}</button>
            <a class="btn btn-ghost" href="{{ route('movie-nights.show', $night) }}">{{ __('Back') }}</a>
        </div>
    </form>
@endsection
