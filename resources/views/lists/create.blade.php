@extends('layouts.app')

@section('title', 'New List')
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('lists.index') }}">
        @include('partials.icon', ['name' => 'arrow-left']) Back to my lists
    </a>

    <header class="page-header">
        <div>
            <h1>New list</h1>
            <p class="page-subtitle">You can add movies to it from any movie's details page.</p>
        </div>
    </header>

    <form class="panel" method="POST" action="{{ route('lists.store') }}">
        @include('lists.partials.form')
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Create list</button>
            <a class="btn btn-ghost" href="{{ route('lists.index') }}">Cancel</a>
        </div>
    </form>
@endsection
