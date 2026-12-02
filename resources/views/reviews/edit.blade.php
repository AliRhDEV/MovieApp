@extends('layouts.app')

@section('title', __('Edit review'))
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('movies.show', $review->movie->tmdb_id) }}#reviews">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to movie') }}
    </a>

    <div class="edit-review-head">
        <div class="thumb" aria-hidden="true">
            @if($review->movie->poster_path)
                <img src="https://image.tmdb.org/t/p/w342{{ $review->movie->poster_path }}" alt="" loading="lazy">
            @else
                <div class="poster-fallback">@include('partials.icon', ['name' => 'film'])</div>
            @endif
        </div>
        <header class="page-header">
            <div>
                <span class="eyebrow">@include('partials.icon', ['name' => 'edit']) {{ __('Your review') }}</span>
                <h1>{{ __('Edit your review of :title', ['title' => $review->movie->title]) }}</h1>
            </div>
        </header>
    </div>

    <form class="panel" action="{{ route('reviews.update', $review) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="rating">{{ __('Rating (1 to 5)') }}</label>
            <select id="rating" name="rating" required @error('rating') aria-invalid="true" aria-describedby="error-rating" @enderror>
                @for($rating = 1; $rating <= 5; $rating++)
                    <option value="{{ $rating }}" @selected(old('rating', $review->rating) == $rating)>{{ $rating }} {{ str_repeat('★', $rating) }}</option>
                @endfor
            </select>
            @error('rating') <p class="field-error" id="error-rating" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="body">{{ __('Review (optional)') }}</label>
            <textarea id="body" name="body" rows="6" maxlength="5000" @error('body') aria-invalid="true" aria-describedby="error-body" @enderror>{{ old('body', $review->body) }}</textarea>
            @error('body') <p class="field-error" id="error-body" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <input type="hidden" name="has_spoilers" value="0">
            <label for="has-spoilers">
                <input id="has-spoilers" type="checkbox" name="has_spoilers" value="1" @checked(old('has_spoilers', $review->has_spoilers)) @error('has_spoilers') aria-invalid="true" aria-describedby="error-has-spoilers" @enderror>
                {{ __('Contains spoilers') }}
            </label>
            @error('has_spoilers') <p class="field-error" id="error-has-spoilers" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">{{ __('Save changes') }}</button>
            <a class="btn btn-ghost" href="{{ route('movies.show', $review->movie->tmdb_id) }}#reviews">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
