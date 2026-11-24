@extends('layouts.app')

@section('title', 'People to follow')
@section('container', 'container-narrow')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/who-to-follow.css') }}">
@endpush

@section('content')
    <a class="back-link" href="{{ route('feed.index') }}">
        @include('partials.icon', ['name' => 'arrow-left']) Back to the feed
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'users']) Who to follow</span>
            <h1>People to follow</h1>
            <p class="page-subtitle">Members followed by people you follow, who like your genres, or who review a lot.</p>
        </div>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="stack">
        @forelse($suggestions as $suggestion)
            @include('users.partials.suggestion-row', ['suggestion' => $suggestion, 'return' => 'suggestions'])
        @empty
            <div class="empty-state">
                <span class="empty-icon">@include('partials.icon', ['name' => 'users'])</span>
                <p>No suggestions right now. You may already follow everyone!</p>
            </div>
        @endforelse
    </div>
@endsection
