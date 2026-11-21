@if(session('status'))
    <p class="review-message success" role="status">{{ session('status') }}</p>
@endif

@if($errors->has('review') || $errors->has('movie'))
    <p class="review-message error" role="alert">{{ $errors->first('review') ?: $errors->first('movie') }}</p>
@endif

@if($hasReviewed)
    <article class="review-form">
        <p class="review-message">You have already reviewed this movie.</p>
        <h3>Your review</h3>
        <p>
            <span class="stars" aria-hidden="true">{{ str_repeat('★', (int) $userReview->rating) }}<span class="off">{{ str_repeat('★', max(0, 5 - (int) $userReview->rating)) }}</span></span>
            Rating: {{ $userReview->rating }}/5
        </p>
        <x-review-body :review="$userReview" />
        @can('update', $userReview)
            <div class="review-actions">
                <a class="btn btn-secondary btn-sm" href="{{ route('reviews.edit', $userReview) }}">
                    @include('partials.icon', ['name' => 'edit']) Edit review
                </a>
                <form action="{{ route('reviews.destroy', $userReview) }}" method="POST"
                      onsubmit="return confirm('Delete your review?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">
                        @include('partials.icon', ['name' => 'trash']) Delete review
                    </button>
                </form>
            </div>
        @endcan
    </article>
@else
    <form class="review-form" action="{{ route('reviews.store', ['id' => $movie['id']]) }}" method="POST">
        @csrf
        <h3>Write a review</h3>

        <label for="review-rating">Rating (1 to 5)</label>
        <select id="review-rating" name="rating" required>
            <option value="">Choose a rating</option>
            @for($rating = 1; $rating <= 5; $rating++)
                <option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }} {{ str_repeat('★', $rating) }}</option>
            @endfor
        </select>
        @error('rating')
            <p class="review-message error" role="alert">{{ $message }}</p>
        @enderror

        <label for="review-body">Review (optional)</label>
        <textarea id="review-body" name="body" rows="5" maxlength="5000" placeholder="What did you think?">{{ old('body') }}</textarea>
        @error('body')
            <p class="review-message error" role="alert">{{ $message }}</p>
        @enderror

        <input type="hidden" name="has_spoilers" value="0">
        <label for="review-has-spoilers">
            <input id="review-has-spoilers" type="checkbox" name="has_spoilers" value="1" @checked(old('has_spoilers', false))>
            Contains spoilers
        </label>
        @error('has_spoilers')
            <p class="review-message error" role="alert">{{ $message }}</p>
        @enderror

        <button class="btn btn-primary btn-block" type="submit">Post review</button>
    </form>
@endif
