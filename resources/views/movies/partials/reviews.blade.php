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
    </article>
@empty
    <p class="section-box">No reviews yet.</p>
@endforelse

@if($reviews)
    {{ $reviews->links('partials.simple-pager') }}
@endif
