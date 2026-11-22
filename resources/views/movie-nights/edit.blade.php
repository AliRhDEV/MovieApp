@extends('layouts.app')

@section('title', 'Edit '.$night->title)
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('movie-nights.show', $night) }}">
        @include('partials.icon', ['name' => 'arrow-left']) Back to the movie night
    </a>

    <header class="page-header">
        <div>
            <h1>Edit movie night</h1>
        </div>
    </header>

    <form class="panel" method="POST" action="{{ route('movie-nights.update', $night) }}">
        @method('PUT')
        @include('movie-nights.partials.form')
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save changes</button>
            <a class="btn btn-ghost" href="{{ route('movie-nights.show', $night) }}">Back</a>
        </div>
    </form>
@endsection
