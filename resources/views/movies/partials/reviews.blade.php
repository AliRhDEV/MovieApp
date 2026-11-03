@forelse($reviews ?? [] as $review)
    <article class="review-card">
        <p class="review-meta">
            <a href="{{ route('users.show', $review->user) }}">{{ $review->user->name }}</a>
            &middot; <time datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->format('M j, Y') }}</time>
            &middot; {{ $review->rating }}/5
        </p>
        @if($review->body)
            <p class="review-body">{{ $review->body }}</p>
        @endif
        <div class="helpful-action">
            <span>{{ $review->likes_count }} helpful</span>
            @if($review->user_id !== auth()->id())
                <form action="{{ route($review->liked_by_me ? 'reviews.unlike' : 'reviews.like', $review) }}" method="POST">
                    @csrf
                    @if($review->liked_by_me)
                        @method('DELETE')
                    @endif
                    <input type="hidden" name="sort" value="{{ $reviewSort }}">
                    <button type="submit">{{ $review->liked_by_me ? 'Unlike' : 'Mark helpful' }}</button>
                </form>
            @endif
        </div>
    </article>
@empty
    <p class="section-box">No reviews yet.</p>
@endforelse

@if($reviews)
    {{ $reviews->links('partials.simple-pager') }}
@endif
