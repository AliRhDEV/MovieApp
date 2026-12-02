@extends('layouts.app')

@section('title', __('New List'))
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('lists.index') }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to my lists') }}
    </a>

    <header class="page-header">
        <div>
            <h1>{{ __('New list') }}</h1>
            <p class="page-subtitle">{{ __('You can add movies to it from any movie\'s details page.') }}</p>
        </div>
    </header>

    <form class="panel form-card" method="POST" action="{{ route('lists.store') }}">
        @include('lists.partials.form')
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">{{ __('Create list') }}</button>
            <a class="btn btn-ghost" href="{{ route('lists.index') }}">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
