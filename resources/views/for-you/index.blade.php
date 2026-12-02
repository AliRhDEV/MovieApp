@extends('layouts.app')

@section('title', __('For you'))

@section('content')
    <div class="results-header page-intro">
        <h1>{{ __('For you') }}</h1>
        <span class="muted">
            {{ __('Based on your favourite genres, people and reviews') }}
            &middot; <a href="{{ route('preferences.edit') }}">{{ __('Edit preferences') }}</a>
        </span>
    </div>

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            @foreach($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif

    @if($hint)
        <div class="alert alert-info" role="status">
            {{ $hint }} &middot; <a href="{{ route('preferences.edit') }}">{{ __('Go to preferences') }}</a>
        </div>
    @endif

    @if($unavailable)
        <p class="alert alert-error" role="alert">{{ __('Suggestions are temporarily unavailable.') }}</p>
    @elseif(count($movies) === 0)
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'star'])</span>
            <p>{{ __('No suggestions yet. Favourite some genres and people, or write a review, to get started.') }}</p>
        </div>
    @else
        <div class="movie-grid">
            @foreach($movies as $movie)
                @include('movies.partials.movie-card', ['movie' => $movie, 'subtitle' => $movie['reason'] ?? null])
            @endforeach
        </div>

        @if($totalPages > 1)
            <nav class="pager" aria-label="{{ __('Pages') }}">
                @if($page > 1)
                    <a href="{{ route('for-you.index', ['page' => $page - 1]) }}" rel="prev"><span class="dir-arrow" aria-hidden="true">&larr;</span> {{ __('Previous') }}</a>
                @else
                    <span class="disabled"><span class="dir-arrow" aria-hidden="true">&larr;</span> {{ __('Previous') }}</span>
                @endif

                <span class="page-status">{{ __('Page :current of :last', ['current' => $page, 'last' => $totalPages]) }}</span>

                @if($page < $totalPages)
                    <a href="{{ route('for-you.index', ['page' => $page + 1]) }}" rel="next">{{ __('Next') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></a>
                @else
                    <span class="disabled">{{ __('Next') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></span>
                @endif
            </nav>
        @endif
    @endif

    @include('movies.partials.preview-dialog')
@endsection
