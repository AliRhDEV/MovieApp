@if(session('status'))
    <p class="review-message success" role="status">{{ session('status') }}</p>
@endif

@if($errors->has('review') || $errors->has('movie'))
    <p class="review-message error" role="alert">{{ $errors->first('review') ?: $errors->first('movie') }}</p>
@endif

@if($hasReviewed)
    <article class="review-form own-review">
        <p class="review-message">{{ __('You have already reviewed this movie.') }}</p>
        <h3>{{ __('Your review') }}</h3>
        <p>
            <span class="stars" aria-hidden="true">{{ str_repeat('★', (int) $userReview->rating) }}<span class="off">{{ str_repeat('★', max(0, 5 - (int) $userReview->rating)) }}</span></span>
            {{ __('Rating: :value/5', ['value' => $userReview->rating]) }}
        </p>
        <x-review-body :review="$userReview" />
        @can('update', $userReview)
            <div class="review-actions">
                <a class="btn btn-secondary btn-sm" href="{{ route('reviews.edit', $userReview) }}">
                    @include('partials.icon', ['name' => 'edit']) {{ __('Edit review') }}
                </a>
                <form action="{{ route('reviews.destroy', $userReview) }}" method="POST"
                      data-confirm="{{ __('Delete your review?') }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">
                        @include('partials.icon', ['name' => 'trash']) {{ __('Delete review') }}
                    </button>
                </form>
            </div>
        @endcan
    </article>
@else
    <form class="review-form" action="{{ route('reviews.store', ['id' => $movie['id']]) }}" method="POST">
        @csrf
        <h3>{{ __('Write a review') }}</h3>

        <label for="review-rating">{{ __('Rating (1 to 5)') }}</label>
        <select id="review-rating" name="rating" required @error('rating') aria-invalid="true" aria-describedby="error-review-rating" @enderror>
            <option value="">{{ __('Choose a rating') }}</option>
            @for($rating = 1; $rating <= 5; $rating++)
                <option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }} {{ str_repeat('★', $rating) }}</option>
            @endfor
        </select>
        @error('rating')
            <p class="review-message error" role="alert" id="error-review-rating">{{ $message }}</p>
        @enderror

        <label for="review-body">{{ __('Review (optional)') }}</label>
        <textarea id="review-body" name="body" rows="5" maxlength="5000" placeholder="{{ __('What did you think?') }}" @error('body') aria-invalid="true" aria-describedby="error-review-body" @enderror>{{ old('body') }}</textarea>
        @error('body')
            <p class="review-message error" role="alert" id="error-review-body">{{ $message }}</p>
        @enderror

        <input type="hidden" name="has_spoilers" value="0">
        <div class="review-form-foot">
            <label class="checkbox" for="review-has-spoilers">
                <input id="review-has-spoilers" type="checkbox" name="has_spoilers" value="1" @checked(old('has_spoilers', false)) @error('has_spoilers') aria-invalid="true" aria-describedby="error-review-has-spoilers" @enderror>
                {{ __('Contains spoilers') }}
            </label>
            @error('has_spoilers')
                <p class="review-message error" role="alert" id="error-review-has-spoilers">{{ $message }}</p>
            @enderror

            <button class="btn btn-primary btn-block" type="submit">{{ __('Post review') }}</button>
        </div>
    </form>
@endif
