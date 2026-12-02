@extends('layouts.app')

@section('title', __('Comments'))
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('movies.show', $review->movie->tmdb_id) }}#reviews">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to movie') }}
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'message']) {{ __('Comments: :count', ['count' => $total]) }}</span>
            <h1>{{ __(':name on :title', ['name' => $review->user->name, 'title' => $review->movie->title]) }}</h1>
        </div>
    </header>

    <article class="review-card">
        <p class="review-meta">
            <span class="stars" aria-hidden="true">{{ str_repeat('★', (int) $review->rating) }}<span class="off">{{ str_repeat('★', max(0, 5 - (int) $review->rating)) }}</span></span>
            <span>{{ $review->rating }}/5</span>
        </p>
        <x-review-body :review="$review" body-class="review-body" />

        @include('reviews.partials.comments', ['review' => $review, 'comments' => $comments->getCollection(), 'total' => $total, 'showAllLink' => false])
    </article>

    @if($comments->isEmpty())
        <p class="muted">{{ __('No comments yet.') }}</p>
    @endif

    {{ $comments->links('partials.simple-pager') }}
@endsection
