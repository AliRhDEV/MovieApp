@extends('layouts.app')

@section('title', __('Edit :title', ['title' => $list->title]))
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('lists.show', $list) }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to the list') }}
    </a>

    <header class="page-header">
        <div>
            <h1>{{ __('Edit list') }}</h1>
        </div>
    </header>

    <form class="panel form-card" method="POST" action="{{ route('lists.update', $list) }}">
        @method('PUT')
        @include('lists.partials.form')
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">{{ __('Save changes') }}</button>
            <a class="btn btn-ghost" href="{{ route('lists.show', $list) }}">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
