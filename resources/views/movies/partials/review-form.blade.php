@if(session('status'))
    <p class="review-message success" role="status">{{ session('status') }}</p>
@endif

@if($errors->has('review') || $errors->has('movie'))
    <p class="review-message error" role="alert">{{ $errors->first('review') ?: $errors->first('movie') }}</p>
@endif

@if($hasReviewed)
    <p class="review-message">You have already reviewed this movie.</p>
    <article class="review-form">
        <h3>Your review</h3>
        <p>Rating: {{ $userReview->rating }}/5</p>
        @if($userReview->body)
            <p>{{ $userReview->body }}</p>
        @endif
        @can('update', $userReview)
            <div class="review-actions">
                <a href="{{ route('reviews.edit', $userReview) }}">Edit review</a>
                <form action="{{ route('reviews.destroy', $userReview) }}" method="POST"
                      onsubmit="return confirm('Delete your review?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit">Delete review</button>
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
                <option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }}</option>
            @endfor
        </select>
        @error('rating')
            <p class="review-message error" role="alert">{{ $message }}</p>
        @enderror

        <label for="review-body">Review (optional)</label>
        <textarea id="review-body" name="body" rows="5" maxlength="5000">{{ old('body') }}</textarea>
        @error('body')
            <p class="review-message error" role="alert">{{ $message }}</p>
        @enderror

        <button type="submit">Post review</button>
    </form>
@endif
